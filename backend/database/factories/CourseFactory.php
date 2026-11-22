<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_code' => strtoupper(fake()->unique()->bothify('IT ###??')),
            'course_description' => fake()->words(3, true),
            'lecture_minutes' => 180,
            'laboratory_minutes' => 0,
            'total_minutes' => 3240,
            'units' => 3,
            'semester' => fake()->randomElement([1, 2]),
            'college_year' => fake()->numberBetween(1, 4),
        ];
    }
}
