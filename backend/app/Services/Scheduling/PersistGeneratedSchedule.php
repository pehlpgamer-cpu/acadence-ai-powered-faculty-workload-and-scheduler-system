<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Exceptions\GenerationFailed;
use App\Models\AcademicTerm;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use App\Services\ScheduleValidation;
use App\Services\ScheduleVersions;
use Illuminate\Support\Facades\DB;

final class PersistGeneratedSchedule
{
    public function __construct(private ScheduleGeneration $generation) {}

    public function save(object $run, array $settings, array $input, array $candidate): void
    {
        DB::transaction(function () use ($run, $settings, $input, $candidate): void {
            $term = AcademicTerm::query()->lockForUpdate()->findOrFail($run->academic_term_id);
            $current = ScheduleVersions::current($term->id);
            if ($term->isArchived() || $current?->id !== $run->schedule_version_id || $current->status !== 'draft') {
                throw new GenerationFailed('The draft changed while generation was running. Start a new run.');
            }
            if (self::fingerprint($this->generation->inputs($term->id, $settings['section_ids'] ?? null)) !== self::fingerprint($input)) {
                throw new GenerationFailed('Scheduling inputs changed while generation was running. Start a new run.');
            }
            if (! WorkloadType::query()->whereKey($settings['workload_type_id'])->exists()) {
                throw new GenerationFailed('The selected workload type was removed. Select an active type and start a new run.');
            }

            $offerings = collect($input['offerings'])->keyBy('id');
            $faculty = array_column($input['faculty'], 'id');
            $rooms = array_column($input['rooms'], 'id');
            $entries = WorkloadSchedule::query()->where('academic_term_id', $term->id);
            $blocks = collect($input['research_blocks'])->keyBy('id');
            $researchFaculty = collect($input['research_activities'])->pluck('faculty_id', 'id');
            $sectionScoped = ($settings['section_ids'] ?? null) !== null;

            // Validate the new draft against retained entries and each entry already inserted.
            (clone $entries)->where('is_locked', false)->whereIn('course_offering_id', $offerings->keys())->delete();
            if ($sectionScoped && $candidate['research'] !== []) {
                throw new GenerationFailed('A section-only run cannot move research blocks.');
            }
            if (! $sectionScoped) {
                if (count($candidate['research']) !== $blocks->count()) {
                    throw new GenerationFailed('The candidate must place every recorded research block.');
                }
                DB::table('research_blocks')->whereIn('id', $blocks->keys())->delete();
            }

            foreach ($candidate['teaching'] as $row) {
                $offering = $offerings->get($row['course_offering_id']);
                if ($offering === null || ! in_array((int) $row['faculty_id'], $faculty, true)
                    || ($row['room_id'] !== null && ! in_array($row['room_id'], $rooms, true))) {
                    throw new GenerationFailed('The candidate referenced an offering, faculty member, or room outside the selected scope.');
                }
                $entry = new WorkloadSchedule([
                    ...$row,
                    ...self::times($row),
                    'academic_term_id' => $term->id,
                    'course_id' => $offering['course_id'],
                    'workload_type_id' => $settings['workload_type_id'],
                    'is_on_site' => $row['room_id'] !== null,
                ]);
                if ($offering['required_room_type_id'] !== null && $row['room_id'] === null) {
                    throw new GenerationFailed('An offering that requires a room type was scheduled without a room.');
                }
                ScheduleValidation::validate($entry);
                $entry->save();
            }

            foreach ($candidate['research'] as $row) {
                $block = $blocks->get($row['research_block_id']);
                if ($block === null || strtotime($row['time_end']) - strtotime($row['time_start'])
                    !== strtotime($block->time_end) - strtotime($block->time_start)) {
                    throw new GenerationFailed('The candidate referenced an unknown research block or changed its duration.');
                }
                $timing = self::times($row);
                ScheduleValidation::validate(new WorkloadSchedule([
                    ...$timing, 'academic_term_id' => $term->id,
                    'faculty_id' => $researchFaculty->get($block->research_activity_id), 'is_on_site' => false,
                ]));
                DB::table('research_blocks')->insert([
                    ...$timing, 'id' => $block->id, 'research_activity_id' => $block->research_activity_id,
                ]);
            }

            $minutes = (clone $entries)->whereIn('course_offering_id', $offerings->keys())->get()
                ->groupBy('course_offering_id')->map(fn ($rows) => $rows->sum('duration_minutes'));
            foreach ($offerings as $offering) {
                if ($minutes->get($offering['id'], 0) !== $offering['required_minutes']) {
                    throw new GenerationFailed(sprintf(
                        'Offering %s requires %d minutes and the candidate provides %d.',
                        $offering['id'], $offering['required_minutes'], $minutes->get($offering['id'], 0),
                    ));
                }
            }

            $workloads = ScheduleVersions::snapshot($term->id, validate: false)['faculty_workloads'];
            $warnings = $workloads->filter(fn ($faculty) =>
                ($faculty['teaching_assessment']['status'] ?? null) === 'exceeded'
                || ($faculty['research_assessment']['status'] ?? null) === 'exceeded'
            )->values();

            $completed = DB::table('schedule_generation_runs')->where('id', $run->id)->where('status', 'running')
                ->update([
                    'status' => 'completed',
                    'result' => json_encode(['teaching_sessions' => count($candidate['teaching']), 'warnings' => $warnings], JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            if (! $completed) {
                throw new GenerationFailed('The generation run expired before its draft could be saved.');
            }
        }, 2);
    }

    private static function fingerprint(array $input): string
    {
        return hash('sha256', json_encode($input, JSON_THROW_ON_ERROR));
    }

    private static function times(array $row): array
    {
        return ['day' => $row['day'], 'time_start' => $row['time_start'].':00', 'time_end' => $row['time_end'].':00'];
    }
}
