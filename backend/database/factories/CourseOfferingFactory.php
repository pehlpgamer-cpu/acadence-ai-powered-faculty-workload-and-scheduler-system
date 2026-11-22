<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseOffering>
 */
class CourseOfferingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_term_id' => AcademicTerm::factory(),
            'course_id' => Course::factory(),
            // The section must live in the offering's term.
            'college_section_id' => fn (array $attributes) => CollegeSection::factory()
                ->create(['academic_term_id' => $attributes['academic_term_id']])
                ->getKey(),
        ];
    }
}
