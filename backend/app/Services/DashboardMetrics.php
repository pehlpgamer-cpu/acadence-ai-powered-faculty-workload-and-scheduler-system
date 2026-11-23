<?php

declare(strict_types=1);

namespace App\Services;

use App\Const\RoleRecords;
use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\CourseOffering;
use App\Models\User;
use App\Models\WorkloadSchedule;
use Illuminate\Support\Facades\DB;

/**
 * Scheduling progress for one term in a fixed number of queries (no per-row lookups).
 * Workload warnings come from the current version's snapshot and are cached briefly.
 */
final class DashboardMetrics
{
    public const int CACHE_SECONDS = 30;

    /** @return array<string, mixed> */
    public static function forTerm(AcademicTerm $term, bool $withOperations): array
    {
        $offerings = CourseOffering::query()->where('academic_term_id', $term->id)
            ->with('course:id,lecture_minutes,laboratory_minutes')->get(['id', 'course_id']);
        $scheduled = WorkloadSchedule::query()->where('academic_term_id', $term->id)->whereNotNull('course_offering_id')
            ->get(['course_offering_id', 'time_start', 'time_end'])
            ->groupBy('course_offering_id')
            ->map(fn ($entries): int => $entries->sum('duration_minutes'));

        $required = $offerings->mapWithKeys(fn (CourseOffering $offering): array => [
            $offering->id => (int) $offering->course?->lecture_minutes + (int) $offering->course?->laboratory_minutes,
        ]);
        $complete = $required->filter(fn (int $minutes, string $id): bool => ($scheduled[$id] ?? 0) >= $minutes)->count();

        $version = ScheduleVersions::current($term->id);
        $professors = User::role(RoleRecords::ROLES['professor']['name'])->count();
        $designated = DB::table('faculty_designation_assignments')->where('academic_term_id', $term->id)->count();
        $latestRun = DB::table('schedule_generation_runs')->where('academic_term_id', $term->id)
            ->orderByDesc('created_at')->first(['status', 'created_at', 'error']);

        return [
            'term' => ['id' => $term->id, 'status' => $term->status->value],
            'offerings' => [
                'total' => $offerings->count(),
                'fully_scheduled' => $complete,
                'required_minutes' => $required->sum(),
                'scheduled_minutes' => $scheduled->sum(),
            ],
            'sections' => CollegeSection::query()->where('academic_term_id', $term->id)->count(),
            'schedule_entries' => WorkloadSchedule::query()->where('academic_term_id', $term->id)->count(),
            'faculty' => ['total' => $professors, 'designated' => $designated],
            'workload' => self::workload($term, $version),
            'version' => $version,
            'latest_generation' => $latestRun,
            'operations' => $withOperations ? [
                'failed_jobs_last_7_days' => DB::table('failed_jobs')->where('failed_at', '>=', now()->subDays(7))->count(),
                'exports_in_progress' => ExportRuns::query()->whereIn('status', ['queued', 'running'])->count(),
            ] : null,
        ];
    }

    /** @return array{teaching_exceeded: int, research_exceeded: int, not_configured: int} */
    private static function workload(AcademicTerm $term, ?object $version): array
    {

        $workloads = collect($version === null
            ? json_decode(json_encode(ScheduleVersions::snapshot($term->id, validate: false), JSON_THROW_ON_ERROR), true)['faculty_workloads']
            : ScheduleVersions::contents($term->id, ScheduleVersions::forTerm($term->id)->where('id', $version->id)->first(['id', 'status', 'snapshot']))['faculty_workloads']);

        $unconfiguredInTerm = $workloads->whereNull('policy')->count();
        if ($version === null || $version->status === 'draft') {
            $missing = User::role('professor')->whereNotIn('id', $workloads->pluck('faculty_id'))->get(['id', 'name']);
            foreach ($missing as $member) {
                $workloads->push(['faculty_id' => $member->id, 'faculty_name' => $member->name, 'policy' => null]);
            }
        }
        $members = $workloads->map(fn ($row) => [
            'id' => $row['faculty_id'], 'name' => $row['faculty_name'],
            'teaching' => $row['teaching_assessment'] ?? null, 'research' => $row['research_assessment'] ?? null,
            'teaching_unit' => data_get($row, 'policy.teaching_unit'), 'research_unit' => data_get($row, 'policy.research_unit'),
        ]);
        $counts = [];
        foreach (['teaching', 'research'] as $kind) {
            $counts[$kind] = $members->countBy(fn ($row) => $row[$kind]['status'] ?? 'unconfigured');
        }

        return [
            'counts' => $counts, 'members' => $members->values(),
            'teaching_exceeded' => $workloads->where('teaching_assessment.status', 'exceeded')->count(),
            'research_exceeded' => $workloads->where('research_assessment.status', 'exceeded')->count(),
            'not_configured' => $unconfiguredInTerm,
        ];
    }
}
