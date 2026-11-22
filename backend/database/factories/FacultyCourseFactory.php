<?php

namespace Database\Factories;

use App\Models\FacultyCourse;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FacultyCourse>
 */
class FacultyCourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'faculty_id' => User::factory(),
            'course_id' => Course::factory(),
        ];
    }
}
