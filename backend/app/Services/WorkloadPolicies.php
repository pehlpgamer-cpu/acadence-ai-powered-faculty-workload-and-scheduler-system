<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Builder as ScheduleQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkloadPolicies
{
    private const array LIMIT_FIELDS = [
        'id', 'teaching_limit', 'research_limit', 'teaching_unit', 'research_unit',
        'teaching_per_scheduled_hour', 'teaching_per_course_unit',
    ];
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
            ->first(self::LIMIT_FIELDS);
    }

    /** Latest policy per designation in one query, with the same fields as limits(). */
    public static function limitsForDesignations(string $termId, array $designationIds): Collection
    {
        $latest = DB::table('workload_policy_revisions')->where('academic_term_id', $termId)
            ->whereIn('faculty_designation_id', array_unique($designationIds))
            ->selectRaw('MAX(id)')->groupBy('faculty_designation_id');

        return DB::table('workload_policy_revisions')->whereIn('id', $latest)
            ->get(['faculty_designation_id', ...self::LIMIT_FIELDS])
            ->keyBy('faculty_designation_id')
            ->map(function (object $row): object {
                unset($row->faculty_designation_id);

                return $row;
            });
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
        return self::assessTeachingEntries($entries, $policy);
    }

    /** Entries are course-linked and already have their course relation loaded. */
    public static function assessTeachingEntries(Collection $entries, object $policy): ?array
    {
        return self::assessTeachingTotals(
            $entries->sum('duration_minutes'),
            (float) $entries->unique('course_offering_id')->sum('course.units'),
            $policy,
        );
    }

    public static function facultyPolicy(string $termId, int $facultyId): ?object
    {
        $designation = DB::table('faculty_designation_assignments')
            ->where('academic_term_id', $termId)->where('faculty_id', $facultyId)
            ->value('faculty_designation_id');

        return self::limits($termId, $designation);
    }

    public static function assessTeachingTotals(int $minutes, float $units, object $policy): ?array
    {
        if ($policy->teaching_per_scheduled_hour === null && $policy->teaching_per_course_unit === null) {
            return null;
        }

        $actual = $minutes / 60 * (float) $policy->teaching_per_scheduled_hour
            + $units * (float) $policy->teaching_per_course_unit;

        return self::assess(number_format($actual, 2, '.', ''), (string) $policy->teaching_limit);
    }

    public static function assertWithinLimit(?array $assessment, string $field, string $label): void
    {
        if (($assessment['status'] ?? null) === 'exceeded') {
            throw ValidationException::withMessages([
                $field => "{$label} would exceed the configured limit ({$assessment['actual']} / {$assessment['limit']}).",
            ]);
        }
    }

    public static function assertFacultyWorkloads(iterable $workloads): void
    {
        foreach ($workloads as $faculty) {
            foreach (['teaching', 'research'] as $kind) {
                self::assertWithinLimit(
                    $faculty[$kind.'_assessment'] ?? null,
                    $kind.'_limit',
                    $faculty['faculty_name'].'’s '.$kind.' workload',
                );
            }
        }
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
