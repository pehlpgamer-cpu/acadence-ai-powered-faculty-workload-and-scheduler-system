<?php

use App\Models\CourseOffering;
use App\Models\WorkloadSchedule;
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

    expect($offerings)->toHaveCount(11)
        ->and($offerings->where('collegeSection.section_code', 'F3'))->toHaveCount(7)
        ->and(WorkloadSchedule::query()->count())->toBe(21);

    foreach ($offerings as $offering) {
        expect($offering->scheduled_minutes)->toBe($offering->required_minutes);
    }
});
