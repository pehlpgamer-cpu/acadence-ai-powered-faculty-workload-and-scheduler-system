<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ResearchActivities
{
    public static function forFaculty(string $termId, int $facultyId): Builder
    {
        return DB::table('research_activities')
            ->where('academic_term_id', $termId)
            ->where('faculty_id', $facultyId);
    }

    public static function summary(string $termId, int $facultyId): array
    {
        $activities = self::forFaculty($termId, $facultyId)->orderBy('title')->orderBy('id')->get();
        return self::summarize($activities, self::blocks($activities));
    }

    /** Load a term's activity and block summaries without querying per faculty member. */
    public static function summaries(string $termId): Collection
    {
        $activities = DB::table('research_activities')->where('academic_term_id', $termId)
            ->orderBy('title')->orderBy('id')->get();
        $blocks = self::blocks($activities);

        return $activities->groupBy('faculty_id')
            ->map(fn (Collection $group) => self::summarize($group, $blocks));
    }

    private static function blocks(Collection $activities): Collection
    {
        return DB::table('research_blocks')->whereIntegerInRaw('research_activity_id', $activities->pluck('id')->all())
            ->orderBy('time_start')->orderBy('id')->get()->groupBy('research_activity_id');
    }

    private static function summarize(Collection $activities, Collection $blocks): array
    {
        return [
            'credited_workload' => number_format((float) $activities->sum('credited_workload'), 2, '.', ''),
            'activities' => $activities->map(fn ($activity) => [
                'id' => $activity->id,
                'title' => $activity->title,
                'credited_workload' => $activity->credited_workload,
                'blocks' => $blocks->get($activity->id, collect()),
            ]),
        ];
    }
}
