<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CurriculumVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CurriculumBackfill
{
    public function apply(): void
    {
        $oldCurriculumTable = Schema::hasTable('program_curriculum_courses')
            ? 'program_curriculum_courses' : 'legacy_program_curriculum_courses';
        DB::transaction(function () use ($oldCurriculumTable): void {
            foreach (DB::table('programs')->orderBy('id')->lockForUpdate()->pluck('id') as $programId) {
                $version = CurriculumVersion::query()->firstOrCreate(
                    ['program_id' => $programId, 'version' => 1],
                    ['name' => 'Initial curriculum', 'status' => 'published'],
                );
                if ($version->wasRecentlyCreated) {
                    DB::table('curriculum_placements')->insertUsing(
                        ['curriculum_version_id', 'course_id', 'college_year', 'semester'],
                        DB::table($oldCurriculumTable)->where('program_id', $programId)
                            ->selectRaw('?::uuid, course_id, college_year, semester', [$version->id]),
                    );
                }
                if ($version->status === 'draft') {
                    continue;
                }
                DB::table('college_sections')->where('program_id', $programId)
                    ->whereNotNull('academic_term_id')->whereNull('curriculum_version_id')
                    ->update(['curriculum_version_id' => $version->id]);
            }

            DB::update(<<<'SQL'
                UPDATE course_offerings o
                SET exception_reason = 'Existing offering preserved during curriculum migration.'
                FROM college_sections s JOIN academic_terms t ON t.id = s.academic_term_id
                WHERE s.id = o.college_section_id AND s.curriculum_version_id IS NOT NULL
                  AND o.exception_reason IS NULL
                  AND NOT EXISTS (
                      SELECT 1 FROM curriculum_placements p WHERE p.curriculum_version_id = s.curriculum_version_id
                      AND p.course_id = o.course_id AND p.college_year = s.college_year AND p.semester = t.semester
                  )
                SQL);
        }, 2);
    }

    public function audit(): array
    {
        return [
            'sections_missing_scope' => DB::table('college_sections')->where(function ($query): void {
                $query->whereNull('program_id')->orWhereNull('academic_term_id');
            })->pluck('id')->all(),
            'sections_without_curriculum' => DB::table('college_sections')->whereNull('curriculum_version_id')->pluck('id')->all(),
            'unclassified_offerings' => DB::table('course_offerings as o')
                ->join('college_sections as s', 's.id', '=', 'o.college_section_id')
                ->join('academic_terms as t', 't.id', '=', 's.academic_term_id')
                ->whereNull('o.exception_reason')->whereNotExists(function ($query): void {
                    $query->selectRaw('1')->from('curriculum_placements as p')
                        ->whereColumn('p.curriculum_version_id', 's.curriculum_version_id')
                        ->whereColumn('p.course_id', 'o.course_id')
                        ->whereColumn('p.college_year', 's.college_year')
                        ->whereColumn('p.semester', 't.semester');
                })->pluck('o.id')->all(),
            'standalone_entries_without_term' => DB::table('workload_schedules')->whereNull('course_offering_id')
                ->whereNull('standalone_term_id')->pluck('id')->all(),
        ];
    }
}
