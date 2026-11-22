<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorkloadSchedule;
use App\Services\AuditLog;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Arr;

/**
 * Audits every schedule edit, manual or generated, once its transaction commits,
 * so rolled-back attempts leave no trail.
 */
final class WorkloadScheduleObserver implements ShouldHandleEventsAfterCommit
{
    private const array IGNORED = ['created_at', 'updated_at', 'deleted_at'];

    public function created(WorkloadSchedule $entry): void
    {
        $this->record('workload_schedule.created', $entry, [], Arr::except($entry->getAttributes(), self::IGNORED));
    }

    public function updated(WorkloadSchedule $entry): void
    {
        $changes = Arr::except($entry->getChanges(), self::IGNORED);
        if ($changes === []) {
            return;
        }

        $this->record('workload_schedule.updated', $entry, Arr::only($entry->getPrevious(), array_keys($changes)), $changes);
    }

    public function deleted(WorkloadSchedule $entry): void
    {
        $this->record('workload_schedule.deleted', $entry, Arr::except($entry->getAttributes(), self::IGNORED), []);
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function record(string $action, WorkloadSchedule $entry, array $old, array $new): void
    {
        AuditLog::record($action, 'workload_schedule', $entry->getKey(), $old, $new, termId: $entry->academic_term_id);
    }
}
