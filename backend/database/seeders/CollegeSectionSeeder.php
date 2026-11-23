<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Program;
use Illuminate\Database\Seeder;

/** Demo BSIT sections for both semesters of AY 2026-2027. */
class CollegeSectionSeeder extends Seeder
{
    public function run(): void
    {
        $program = Program::query()->where('code', 'BSIT')->first();
        if ($program === null) {
            return;
        }

        $terms = AcademicTerm::query()->active()->where('academic_year', '2026-2027')->whereIn('semester', [1, 2])->get();
        foreach ($terms as $term) {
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
}
