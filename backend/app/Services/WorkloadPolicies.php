<?php

declare(strict_types=1);

namespace App\Services;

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
            ->first(['id', 'teaching_limit', 'research_limit', 'teaching_unit', 'research_unit']);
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
