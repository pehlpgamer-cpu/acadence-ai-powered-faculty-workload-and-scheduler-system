<?php

namespace Database\Factories;

use App\Enums\AcademicTermStatus;
use App\Models\AcademicTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicTerm>
 */
class AcademicTermFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2000, 2999);

        return [
            'academic_year' => $year.'-'.($year + 1),
            'semester' => 1,
            'start_date' => "{$year}-08-01",
            'end_date' => "{$year}-12-15",
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => AcademicTermStatus::Archived,
            'archived_at' => now(),
        ]);
    }
}
