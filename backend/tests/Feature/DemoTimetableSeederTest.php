<?php

use App\Models\CourseOffering;
use App\Models\WorkloadSchedule;
use App\Services\ScheduleVersions;
use Database\Seeders\CourseOfferingSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WorkloadScheduleSeeder;

test('the demo timetable seeds complete offerings without duplicating sessions', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(CourseOfferingSeeder::class);
    $this->seed(WorkloadScheduleSeeder::class);

    $offerings = CourseOffering::query()->whereHas('course', fn ($query) =>
        $query->whereIn('course_code', WorkloadScheduleSeeder::courseCodes()))
        ->with(['course', 'collegeSection', 'workloadSchedules'])->get();

    expect($offerings)->toHaveCount(17)
        ->and($offerings->where('collegeSection.section_code', 'F3'))->toHaveCount(7)
        ->and(WorkloadSchedule::query()->count())->toBe(37)
        ->and($offerings->where('collegeSection.section_code', 'F4'))->toHaveCount(2);
    $this->assertDatabaseCount('faculty_designation_assignments', 9);
    $this->assertDatabaseCount('workload_policy_revisions', 3);
    $this->assertDatabaseCount('research_activities', 3);
    $this->assertDatabaseCount('research_blocks', 3);

    $facultyWorkloads = ScheduleVersions::snapshot($offerings->first()->academic_term_id, validate: false)['faculty_workloads'];
    expect($facultyWorkloads->pluck('teaching_assessment.status')->filter())->not->toContain('exceeded')
        ->and($facultyWorkloads->pluck('research_assessment.status')->filter())->not->toContain('exceeded');

    foreach ($offerings as $offering) {
        expect($offering->scheduled_minutes)->toBe($offering->required_minutes);
    }
});
