<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FacultyDesignation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FacultyDesignation> */
final class FacultyDesignationFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->jobTitle()];
    }
}
