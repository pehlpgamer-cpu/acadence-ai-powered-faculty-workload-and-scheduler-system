<?php

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\CourseOffering;
use App\Models\WorkloadSchedule;
use App\Services\ScheduleVersions;
use Database\Seeders\CourseOfferingSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoFacultyDesignationSeeder;
use Database\Seeders\WorkloadScheduleSeeder;

test('the demo timetable seeds complete offerings without duplicating sessions', function () {
    $this->seed(DatabaseSeeder::class);
    $semesterOne = AcademicTerm::query()->where('academic_year', '2026-2027')->where('semester', 1)->sole();
    $semesterTwo = AcademicTerm::query()->where('academic_year', '2026-2027')->where('semester', 2)->sole();
    $otherProgramSection = CollegeSection::factory()->create([
        'academic_term_id' => $semesterOne->id, 'college_year' => 1,
    ]);
    $this->seed(CourseOfferingSeeder::class);
    expect($otherProgramSection->offerings()->count())->toBe(0)
        ->and(CourseOffering::query()->where('academic_term_id', $semesterOne->id)
            ->whereHas('course', fn ($query) => $query->where('course_code', 'IT201'))->count())->toBe(0)
        ->and(CourseOffering::query()->where('academic_term_id', $semesterTwo->id)
            ->whereHas('course', fn ($query) => $query->where('course_code', 'IT201'))->count())->toBe(3);
    $this->seed(WorkloadScheduleSeeder::class);
    $this->seed(DemoFacultyDesignationSeeder::class);

    $offerings = CourseOffering::query()->whereHas('course', fn ($query) =>
        $query->whereIn('course_code', WorkloadScheduleSeeder::courseCodes()))
        ->with(['course', 'collegeSection', 'workloadSchedules'])->get();

    expect($offerings)->toHaveCount(18)
        ->and($offerings->where('collegeSection.section_code', 'F3'))->toHaveCount(7)
        ->and(WorkloadSchedule::query()->count())->toBe(38)
        ->and($offerings->where('collegeSection.section_code', 'F4'))->toHaveCount(3);
    $this->assertDatabaseCount('faculty_designation_assignments', 20);
    $this->assertDatabaseCount('workload_policy_revisions', 6);
    $this->assertDatabaseCount('research_activities', 4);
    $this->assertDatabaseCount('research_blocks', 4);

    $facultyWorkloads = ScheduleVersions::snapshot($offerings->first()->academic_term_id, validate: false)['faculty_workloads'];
    expect($facultyWorkloads->pluck('teaching_assessment.status')->filter())->not->toContain('exceeded')
        ->and($facultyWorkloads->pluck('research_assessment.status')->filter())->not->toContain('exceeded');

    foreach (['faculty_courses', 'course_rooms', 'scheduling_windows'] as $table) {
        expect(\Illuminate\Support\Facades\DB::table($table)->count())->toBeGreaterThan(0);
    }
    foreach (\App\Models\WorkloadSchedule::query()->get() as $entry) {
        \App\Services\ScheduleValidation::validate($entry);
    }

    foreach ($offerings as $offering) {
        expect($offering->scheduled_minutes)->toBe($offering->required_minutes);
    }
});
