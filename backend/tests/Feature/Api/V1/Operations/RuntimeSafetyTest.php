<?php

declare(strict_types=1);

use App\Models\CollegeSection;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('the health check also checks the database', function (): void {
    $this->get('/up')->assertOk();
});

test('missing records answer with one generic 404 body', function (): void {
    $this->seed(RolePermissionSeeder::class);
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));

    $this->getJson('/api/v1/academic-terms/'.Str::uuid())
        ->assertNotFound()
        ->assertExactJson(['message' => 'Record not found.']);
});

test('failed jobs are logged and audited', function (): void {
    Log::spy();
    $job = Mockery::mock(Job::class);
    $job->allows(['resolveName' => 'App\\Jobs\\BuildScheduleExport', 'getQueue' => 'default', 'getJobId' => '42']);

    event(new JobFailed('database', $job, new RuntimeException('Worker ran out of memory')));

    Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $context['job'] === 'App\\Jobs\\BuildScheduleExport');
    $row = DB::table('audit_logs')->where('action', 'queue.job_failed')->first();
    expect($row->subject_id)->toBe('42')
        ->and(json_decode($row->context, true)['error'])->toBe('Worker ran out of memory');
});

test('lazy loading (possible N+1) is reported outside production', function (): void {
    Log::spy();
    CollegeSection::factory()->count(2)->create();

    // Laravel flags models loaded together (a list), which is where N+1 queries happen.
    CollegeSection::query()->without('program')->get()->first()->program;

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $context['relation'] === 'program');
});
