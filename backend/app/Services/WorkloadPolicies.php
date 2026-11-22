<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Builder as ScheduleQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class WorkloadPolicies
{
    public static function revisions(string $termId, string $designationId): Builder
    {
        return DB::table('workload_policy_revisions')
            ->where('academic_term_id', $termId)
            ->where('faculty_designation_id', $designationId)
            ->orderByDesc('id');
    }

    public static function limits(string $termId, ?string $designationId): ?object
    {
        if ($designationId === null) {
            return null;
        }

        return self::revisions($termId, $designationId)
            ->first([
                'id', 'teaching_limit', 'research_limit', 'teaching_unit', 'research_unit',
                'teaching_per_scheduled_hour', 'teaching_per_course_unit',
            ]);
    }

    public static function assessTeaching(ScheduleQuery $schedules, object $policy, ?\App\Models\WorkloadSchedule $proposed = null): ?array
    {
        if ($policy->teaching_per_scheduled_hour === null && $policy->teaching_per_course_unit === null) {
            return null;
        }

        $entries = (clone $schedules)->whereNotNull('course_offering_id')->with('course')
            ->when($proposed?->exists, fn ($query) => $query->whereKeyNot($proposed->getKey()))
            ->get();
        if ($proposed?->course_offering_id !== null) {
            $entries->push($proposed->load('course'));
        }
        $hours = $entries->sum('duration_minutes') / 60;
        $units = $entries->unique('course_offering_id')->sum('course.units');
        $actual = $hours * (float) $policy->teaching_per_scheduled_hour
            + $units * (float) $policy->teaching_per_course_unit;

        return self::assess(number_format($actual, 2, '.', ''), (string) $policy->teaching_limit);
    }

    /** Compare values at the stored two-decimal precision. */
    public static function assess(string $actual, string $limit): array
    {
        $actualCents = (int) round((float) $actual * 100);
        $limitCents = (int) round((float) $limit * 100);
        $difference = $actualCents - $limitCents;

        return [
            'actual' => $actual,
            'limit' => $limit,
            'excess' => number_format(max(0, $difference) / 100, 2, '.', ''),
            'status' => match ($difference <=> 0) {
                1 => 'exceeded',
                0 => 'at_limit',
                -1 => 'normal',
            },
        ];
    }
}
