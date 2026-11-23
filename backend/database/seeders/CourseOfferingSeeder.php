<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use Illuminate\Database\Seeder;

/**
 * Offers every course to each section of the same year level in the first
 * active term, e.g. IT101 to BSIT 1-F1, 1-F2 and 1-F3.
 * Needs CollegeSectionSeeder and CourseSeeder first.
 */
class CourseOfferingSeeder extends Seeder
{
    public function run(): void
    {
        $term = AcademicTerm::query()->active()->orderBy('start_date')->first();

        if ($term === null) {
            return;
        }

        $sections = CollegeSection::query()->where('academic_term_id', $term->id)->get()->groupBy('college_year');

        foreach (Course::query()->whereNotIn('course_code', WorkloadScheduleSeeder::courseCodes())->get() as $course) {
            foreach ($sections->get($course->college_year, collect()) as $section) {
                CourseOffering::query()->firstOrCreate([
                    'academic_term_id' => $term->id,
                    'course_id' => $course->id,
                    'college_section_id' => $section->id,
                ]);
            }
        }
    }
}
