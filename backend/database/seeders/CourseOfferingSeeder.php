<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AcademicTermStatus;
use App\Models\CourseOffering;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseOfferingSeeder extends Seeder
{
    public function run(): void
    {
        $matches = DB::table('program_curriculum_courses as placement')
            ->join('college_sections as section', function ($join): void {
                $join->on('section.program_id', '=', 'placement.program_id')
                    ->on('section.college_year', '=', 'placement.college_year');
            })
            ->join('academic_terms as term', function ($join): void {
                $join->on('term.id', '=', 'section.academic_term_id')
                    ->on('term.semester', '=', 'placement.semester');
            })
            ->join('courses as course', 'course.id', '=', 'placement.course_id')
            ->join('programs as program', 'program.id', '=', 'placement.program_id')
            ->where('term.status', AcademicTermStatus::Active->value)
            ->whereNull('term.deleted_at')
            ->whereNull('section.deleted_at')
            ->whereNull('course.deleted_at')
            ->whereNull('program.deleted_at')
            ->get(['term.id as academic_term_id', 'course.id as course_id', 'section.id as college_section_id']);

        foreach ($matches as $match) {
            CourseOffering::query()->firstOrCreate((array) $match);
        }
    }
}
