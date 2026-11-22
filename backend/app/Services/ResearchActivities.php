<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Query\Builder;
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
        $blocks = DB::table('research_blocks')
            ->whereIn('research_activity_id', $activities->pluck('id'))
            ->orderBy('time_start')->get()->groupBy('research_activity_id');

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
