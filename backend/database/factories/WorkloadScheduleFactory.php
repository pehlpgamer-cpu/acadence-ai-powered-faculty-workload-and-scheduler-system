<?php

namespace Database\Factories;

use App\Models\WorkloadSchedule;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Models\WorkloadType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkloadSchedule>
 */
class WorkloadScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->numberBetween(7, 16);

        return [
            'academic_term_id' => AcademicTerm::factory(),
            'is_on_site' => true,
            'time_start' => sprintf('%02d:00:00', $start),
            'time_end' => sprintf('%02d:30:00', $start + 1),
            'day' => fake()->randomElement(['mon', 'tue', 'wed', 'thu', 'fri']),
            'workload_type_id' => WorkloadType::factory(),
            'faculty_id' => User::factory(),
            'course_id' => null,
            'room_id' => null,
        ];
    }
}
