<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\WorkloadSchedule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScheduleVersions
{
    public static function forTerm(string $termId): Builder
    {
        return DB::table('schedule_versions')->where('academic_term_id', $termId);
    }

    public static function current(string $termId): ?object
    {
        return self::forTerm($termId)->orderByDesc('version')->first([
            'id', 'version', 'status',
        ]);
    }

    public static function draft(AcademicTerm $term, int $actor, bool $startRevision = false): int
    {
        if ($term->isArchived()) {
            throw ValidationException::withMessages(['academic_term_id' => 'This academic term is archived.']);
        }

        $current = self::current($term->id);
        if ($current?->status === 'draft') {
            return $current->id;
        }
        if ($current !== null && ! $startRevision) {
            throw ValidationException::withMessages(['schedule_version' => 'Start a new draft to edit this timetable.']);
        }

        return DB::table('schedule_versions')->insertGetId([
            'academic_term_id' => $term->id,
            'version' => ($current?->version ?? 0) + 1,
            'status' => 'draft',
            'created_by' => $actor,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function snapshot(string $termId, bool $validate = true): array
    {
        if ($validate) {
            ScheduleValidation::assertContactTime($termId);
        }
        $schedules = WorkloadSchedule::query()->where('academic_term_id', $termId);
        $entries = (clone $schedules)->with([
            'faculty:id,name', 'room', 'courseOffering.course', 'courseOffering.collegeSection',
        ])->orderBy('id')->get();

        foreach ($entries as $entry) {
            if ($validate) {
                ScheduleValidation::validate($entry);
            }
            $entry->courseOffering?->setAppends([]);
        }

        $assignments = DB::table('faculty_designation_assignments')
            ->where('academic_term_id', $termId)->get()->keyBy('faculty_id');
        $researchFaculty = DB::table('research_activities')->where('academic_term_id', $termId)->pluck('faculty_id');
        $faculty = $entries->pluck('faculty_id')->concat($assignments->keys())->concat($researchFaculty)->unique()->values();
        $names = DB::table('users')->whereIn('id', $faculty)->pluck('name', 'id');
        $workloads = $faculty->map(function (int $id) use ($termId, $assignments, $names, $schedules, $validate): array {
            $assignment = $assignments->get($id);
            $policy = WorkloadPolicies::limits($termId, $assignment?->faculty_designation_id);
            $research = ResearchActivities::summary($termId, $id);
            if ($validate) {
                foreach ($research['activities'] as $activity) {
                    foreach ($activity['blocks'] as $block) {
                        ScheduleValidation::validate(new WorkloadSchedule([
                            'academic_term_id' => $termId, 'faculty_id' => $id, 'is_on_site' => false,
                            'day' => $block->day,
                            'time_start' => strlen($block->time_start) === 5 ? $block->time_start.':00' : $block->time_start,
                            'time_end' => strlen($block->time_end) === 5 ? $block->time_end.':00' : $block->time_end,
                        ]), $block->id);
                    }
                }
            }
            $teaching = $policy === null ? null : WorkloadPolicies::assessTeaching((clone $schedules)->where('faculty_id', $id), $policy);

            return [
                'faculty_id' => $id,
                'faculty_name' => $names->get($id),
                'designation' => $assignment,
                'policy' => $policy,
                'teaching_assessment' => $teaching,
                'research' => $research,
                'research_assessment' => $policy === null ? null
                    : WorkloadPolicies::assess($research['credited_workload'], (string) $policy->research_limit),
            ];
        });

        return ['entries' => $entries, 'faculty_workloads' => $workloads];
    }
}
