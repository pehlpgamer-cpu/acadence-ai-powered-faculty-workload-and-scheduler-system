<?php

namespace Database\Factories;

use App\Models\WorkloadType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkloadType>
 */
class WorkloadTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->unique()->lexify('type-????'),
        ];
    }
}
