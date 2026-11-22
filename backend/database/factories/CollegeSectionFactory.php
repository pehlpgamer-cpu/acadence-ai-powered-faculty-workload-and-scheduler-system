<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CollegeSection>
 */
class CollegeSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->numberBetween(1, 9);

        return [
            'academic_term_id' => AcademicTerm::factory(),
            'program_id' => Program::factory(),
            'student_quantity' => fake()->numberBetween(20, 45),
            'section_number' => $number,
            'section_code' => 'F'.$number,
            'college_year' => fake()->numberBetween(1, 4),
        ];
    }
}
