<?php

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
use Illuminate\Support\Facades\Gate;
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
    }
}
