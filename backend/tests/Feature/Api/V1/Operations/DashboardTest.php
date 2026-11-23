<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\User;
use App\Models\WorkloadSchedule;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->term = AcademicTerm::factory()->create();
    $this->ana = User::factory()->create()->assignRole('professor');
    User::factory()->create()->assignRole('professor');

    $course = Course::factory()->create(['lecture_minutes' => 90, 'laboratory_minutes' => 0]);
    $done = CourseOffering::factory()->create(['academic_term_id' => $this->term->id, 'course_id' => $course->id]);
    $short = CourseOffering::factory()->create(['academic_term_id' => $this->term->id, 'course_id' => $course->id]);
    foreach ([[$done, '07:30:00', '09:00:00'], [$short, '10:00:00', '11:00:00']] as [$offering, $start, $end]) {
        WorkloadSchedule::factory()->create([
            'academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id, 'day' => 'mon',
            'course_offering_id' => $offering->id, 'course_id' => $course->id, 'time_start' => $start, 'time_end' => $end,
        ]);
    }

    $designation = FacultyDesignation::factory()->create();
    DB::table('faculty_designation_assignments')->insert([
        'faculty_id' => $this->ana->id, 'academic_term_id' => $this->term->id,
        'faculty_designation_id' => $designation->id, 'designation_name' => $designation->name,
    ]);
    $this->url = "/api/v1/academic-terms/{$this->term->id}/dashboard";
});

test('the dashboard reports scheduling progress for the term', function (): void {
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));

    $this->getJson($this->url)->assertOk()
        ->assertJsonPath('offerings.total', 2)
        ->assertJsonPath('offerings.fully_scheduled', 1)
        ->assertJsonPath('offerings.required_minutes', 180)
        ->assertJsonPath('offerings.scheduled_minutes', 150)
        ->assertJsonPath('sections', 2)
        ->assertJsonPath('schedule_entries', 2)
        ->assertJsonPath('faculty.total', 2)
        ->assertJsonPath('faculty.designated', 1)
        // Ana has a designation but no policy; the other professor has nothing in this term.
        ->assertJsonPath('workload.not_configured', 1)
        ->assertJsonPath('operations.failed_jobs_last_7_days', 0);
});

test('the dean sees the dashboard; faculty do not', function (): void {
    Sanctum::actingAs(User::factory()->create()->assignRole('dean'));
    $this->getJson($this->url)->assertOk();

    Sanctum::actingAs($this->ana);
    $this->getJson($this->url)->assertForbidden();
});

test('the dashboard runs a fixed number of queries however many entries exist', function (): void {
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $this->getJson($this->url)->assertOk();

    $countQueries = function (): int {
        cache()->flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($this->url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    WorkloadSchedule::factory()->count(20)->create(['academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id]);
    $before = $countQueries();
    WorkloadSchedule::factory()->count(20)->create(['academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id]);

    expect($countQueries())->toBe($before);
});


test('dashboard snapshot queries stay bounded as faculty, designations, and research activity grow', function (): void {
    $registrar = User::factory()->create()->assignRole('registrar');
    Sanctum::actingAs($registrar);
    $termId = $this->term->id;

    $addMember = function (User $member) use ($registrar, $termId): void {
        $designation = FacultyDesignation::factory()->create();
        DB::table('faculty_designation_assignments')->updateOrInsert(
            ['academic_term_id' => $termId, 'faculty_id' => $member->id],
            ['faculty_designation_id' => $designation->id, 'designation_name' => $designation->name],
        );
        DB::table('workload_policy_revisions')->insert([
            'academic_term_id' => $termId, 'faculty_designation_id' => $designation->id,
            'changed_by' => $registrar->id, 'teaching_unit' => 'credits', 'research_unit' => 'credits',
            'teaching_limit' => 6, 'research_limit' => 2, 'teaching_per_course_unit' => 1, 'created_at' => now(),
        ]);
        $activity = DB::table('research_activities')->insertGetId([
            'academic_term_id' => $termId, 'faculty_id' => $member->id,
            'title' => 'Capacity research fixture', 'credited_workload' => 3, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('research_blocks')->insert([
            'research_activity_id' => $activity, 'day' => 'fri', 'time_start' => '13:00', 'time_end' => '14:00',
        ]);
    };
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($this->url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $addMember($this->ana);
    $before = $countQueries();
    foreach (range(1, 4) as $_) {
        $addMember(User::factory()->create()->assignRole('professor'));
    }

    expect($countQueries())->toBeLessThanOrEqual($before);
    $this->getJson($this->url)->assertOk()->assertJsonPath('workload.research_exceeded', 5);
});
