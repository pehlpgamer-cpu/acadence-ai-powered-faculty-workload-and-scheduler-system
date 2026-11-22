<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use Illuminate\Database\Seeder;

class AcademicTermSeeder extends Seeder
{
    public function run(): void
    {
        $terms = [
            ['academic_year' => '2026-2027', 'semester' => 1, 'start_date' => '2026-08-10', 'end_date' => '2026-12-18'],
            ['academic_year' => '2026-2027', 'semester' => 2, 'start_date' => '2027-01-11', 'end_date' => '2027-05-21'],
        ];

        foreach ($terms as $term) {
            AcademicTerm::query()->firstOrCreate(
                ['academic_year' => $term['academic_year'], 'semester' => $term['semester']],
                $term,
            );
        }
    }
}
