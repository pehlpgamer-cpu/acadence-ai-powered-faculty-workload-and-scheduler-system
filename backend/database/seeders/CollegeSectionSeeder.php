<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Program;
use Illuminate\Database\Seeder;

/**
 * Sections F1-F3 for every year of BSIT in the first active term.
 * Needs ProgramSeeder and AcademicTermSeeder first.
 */
class CollegeSectionSeeder extends Seeder
{
    public function run(): void
    {
        $term = AcademicTerm::query()->active()->orderBy('start_date')->first();
        $program = Program::query()->where('code', 'BSIT')->first();

        if ($term === null || $program === null) {
            return;
        }

        foreach (range(1, 4) as $year) {
            foreach (range(1, 3) as $number) {
                CollegeSection::query()->firstOrCreate(
                    [
                        'academic_term_id' => $term->id,
                        'program_id' => $program->id,
                        'college_year' => $year,
                        'section_code' => "F{$number}",
                    ],
                    ['section_number' => $number, 'student_quantity' => 40],
                );
            }
        }
    }
}
