<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AcademicTerm;
use App\Models\Building;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CourseRoom;
use App\Models\FacultyCourse;
use App\Models\Gender;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use App\Policies\Api\V1\AcademicTermPolicy;
use App\Policies\Api\V1\BuildingPolicy;
use App\Policies\Api\V1\CollegeSectionPolicy;
use App\Policies\Api\V1\CoursePolicy;
use App\Policies\Api\V1\CourseOfferingPolicy;
use App\Policies\Api\V1\CourseRoomPolicy;
use App\Policies\Api\V1\FacultyCoursePolicy;
use App\Policies\Api\V1\GenderPolicy;
use App\Policies\Api\V1\ProgramPolicy;
use App\Policies\Api\V1\RolePolicy;
use App\Policies\Api\V1\RoomPolicy;
use App\Policies\Api\V1\RoomTypePolicy;
use App\Policies\Api\V1\UserPolicy;
use App\Policies\Api\V1\WorkloadSchedulePolicy;
use App\Policies\Api\V1\WorkloadTypePolicy;
use Dedoc\Scramble\Scramble;
use App\Services\Scheduling\OpenAiScheduleProvider;
use App\Services\Scheduling\ScheduleProvider;
use App\Services\AuditLog;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ScheduleProvider::class, OpenAiScheduleProvider::class);
        // if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
        //     $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
        //     $this->app->register(TelescopeServiceProvider::class);
        // }

        // Scramble::ignoreDefaultRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Policies live under App\Policies\Api\V1, so auto-discovery cannot find them.
        Gate::policy(AcademicTerm::class, AcademicTermPolicy::class);
        Gate::policy(Building::class, BuildingPolicy::class);
        Gate::policy(CollegeSection::class, CollegeSectionPolicy::class);
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(CourseOffering::class, CourseOfferingPolicy::class);
        Gate::policy(CourseRoom::class, CourseRoomPolicy::class);
        Gate::policy(FacultyCourse::class, FacultyCoursePolicy::class);
        Gate::policy(Gender::class, GenderPolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Room::class, RoomPolicy::class);
        Gate::policy(RoomType::class, RoomTypePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(WorkloadSchedule::class, WorkloadSchedulePolicy::class);
        Gate::policy(WorkloadType::class, WorkloadTypePolicy::class);

        $this->configureRateLimiting();
        $this->configureRuntimeSafety();
        $this->monitorBackgroundJobs();

        // Reset links open the SPA, which posts the token back to /api/v1/auth/reset-password.
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim((string) config('app.frontend_url'), '/')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->getEmailForPasswordReset()]));
    }

    /**
     * Outside production, report N+1 queries (lazy loading) in the log instead of hiding them;
     * in production, generate https URLs. /up also checks the database, not just PHP.
     */
    private function configureRuntimeSafety(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            Log::warning('Lazy loading detected (possible N+1 query).', ['model' => $model::class, 'relation' => $relation]);
        });

        URL::forceHttps($this->app->isProduction());

        Event::listen(DiagnosingHealth::class, function (): void {
            DB::connection()->getPdo();
        });
    }

    /**
     * Failed jobs are logged and audited (the job row itself stays in failed_jobs for retry);
     * a long queue is logged so a stuck or missing worker is noticed.
     */
    private function monitorBackgroundJobs(): void
    {
        Queue::failing(function (JobFailed $event): void {
            $details = [
                'job' => $event->job->resolveName(),
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
                'error' => mb_substr($event->exception->getMessage(), 0, 500),
            ];
            Log::error('Queue job failed.', $details);
            AuditLog::record('queue.job_failed', 'job', $event->job->getJobId(), context: $details);
        });

        Event::listen(QueueBusy::class, function (QueueBusy $event): void {
            Log::warning('Queue is backing up; check the queue worker.', [
                'connection' => $event->connection,
                'queue' => $event->queue,
                'size' => $event->size,
            ]);
        });
    }

    /**
     * Named limiters used by routes/api_v1.php. Sign-in is limited per email and per IP,
     * and every lockout is audited.
     */
    private function configureRateLimiting(): void
    {
        $byUser = fn (Request $request): string => (string) ($request->user()?->getKey() ?? $request->ip());
        $lockout = fn (string $action) => function (Request $request, array $headers) use ($action) {
            AuditLog::record($action, context: ['email' => Str::lower((string) $request->input('email'))]);

            return response()->json(['message' => 'Too many attempts. Try again in a minute.'], 429, $headers);
        };

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by('login:'.Str::lower((string) $request->input('email')).'|'.$request->ip())->response($lockout('auth.login_throttled')),
            Limit::perMinute(20)->by('login-ip:'.$request->ip())->response($lockout('auth.login_throttled')),
        ]);
        RateLimiter::for('password', fn (Request $request): Limit => Limit::perMinute(3)
            ->by('password:'.Str::lower((string) $request->input('email')).'|'.$request->ip())
            ->response($lockout('auth.password_throttled')));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(10)->by('register:'.$request->ip()));
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(240)->by('api:'.$byUser($request)));
        RateLimiter::for('exports', fn (Request $request): Limit => Limit::perMinute(10)->by('exports:'.$byUser($request)));
        RateLimiter::for('generation', fn (Request $request): Limit => Limit::perMinute(6)->by('generation:'.$byUser($request)));
    }
}
