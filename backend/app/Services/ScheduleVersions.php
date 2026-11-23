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

    /**
     * The version an export reads: the given one, or the latest published one.
     * Without $allowDrafts a draft never resolves, so self-service sees only released timetables.
     */
    public static function forExport(string $termId, ?int $versionId, bool $allowDrafts): ?object
    {
        return self::forTerm($termId)
            ->when(
                $versionId !== null,
                fn (Builder $query) => $query->where('id', $versionId),
                fn (Builder $query) => $query->where('status', 'published')->orderByDesc('version'),
            )
            ->when(! $allowDrafts, fn (Builder $query) => $query->where('status', '!=', 'draft'))
            ->first(['id', 'version', 'status', 'published_at', 'snapshot']);
    }

    /**
     * forExport() or a 422 that says what to pick.
     */
    public static function forExportOrFail(string $termId, ?int $versionId, bool $allowDrafts): object
    {
        return self::forExport($termId, $versionId, $allowDrafts)
            ?? throw ValidationException::withMessages(['version' => $versionId === null
                ? 'This term has no published schedule yet.'
                : 'Pick a schedule version of this term.']);
    }

    /**
     * A version's entries and faculty workloads as plain arrays: the frozen snapshot of a
     * published or archived version, or the live (unvalidated) data of a draft.
     *
     * @return array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}
     */
    public static function contents(string $termId, object $version): array
    {
        $json = $version->status === 'draft'
            ? json_encode(self::snapshot($termId, validate: false), JSON_THROW_ON_ERROR)
            : $version->snapshot;

        return json_decode($json ?? '{"entries":[],"faculty_workloads":[]}', true, flags: JSON_THROW_ON_ERROR);
    }

    public static function snapshot(string $termId, bool $validate = true): array
    {
        if ($validate) {
            ScheduleValidation::assertContactTime($termId);
        }
        $schedules = WorkloadSchedule::query()->forTerm($termId);
        $entries = (clone $schedules)->with([
            'faculty:id,name', 'room', 'workloadType:id,type', 'courseOffering.course', 'courseOffering.collegeSection.program',
        ])->orderBy('id')->get();

        foreach ($entries as $entry) {
            if ($validate) {
                ScheduleValidation::validate($entry);
            }
            $entry->courseOffering?->setAppends(['academic_term_id']);
        }

        $assignments = DB::table('faculty_designation_assignments')
            ->where('academic_term_id', $termId)->get()->keyBy('faculty_id');
        $researchSummaries = ResearchActivities::summaries($termId);
        $faculty = $entries->pluck('faculty_id')->concat($assignments->keys())->concat($researchSummaries->keys())->unique()->values();
        $names = DB::table('users')->whereIn('id', $faculty)->pluck('name', 'id');

        $policies = WorkloadPolicies::limitsForDesignations($termId, $assignments->pluck('faculty_designation_id')->all());
        $teachingEntries = $entries->whereNotNull('course_offering_id')->load('course:id,units');
        $teachingByFaculty = $teachingEntries->groupBy('faculty_id');
        $workloads = $faculty->map(function (int $id) use ($termId, $assignments, $names, $policies, $researchSummaries, $teachingByFaculty, $validate): array {
            $assignment = $assignments->get($id);
            $policy = $policies->get($assignment?->faculty_designation_id);
            $research = $researchSummaries->get($id, ['credited_workload' => '0.00', 'activities' => collect()]);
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
            $teaching = $policy === null ? null : WorkloadPolicies::assessTeachingEntries($teachingByFaculty->get($id, collect()), $policy);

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

        if ($validate) {
            WorkloadPolicies::assertFacultyWorkloads($workloads);
        }

        // The calculation-only course relation is excluded from the snapshot.
        $teachingEntries->each(fn (WorkloadSchedule $entry) => $entry->unsetRelation('course'));

        return ['entries' => $entries, 'faculty_workloads' => $workloads];
    }
}
