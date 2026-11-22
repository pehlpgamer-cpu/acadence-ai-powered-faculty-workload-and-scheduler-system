<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Permissions\V1\Abilities;
use Illuminate\Auth\Access\Response;

final class WorkloadSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_INDEX);
    }

    /** Scoped grant: list only the entries the user teaches (the controller adds the filter). */
    public function viewOwn(User $user): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_OWNER_INDEX);
    }

    public function view(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        if ($user->can(Abilities::WORKLOAD_SCHEDULES_SHOW)) {
            return true;
        }

        // Scoped grant: BOTH the owner permission AND being the assigned faculty are required.
        return $user->can(Abilities::WORKLOAD_SCHEDULES_OWNER_SHOW)
            && (string) $workloadSchedule->faculty_id === (string) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_CREATE);
    }

    public function update(User $user, WorkloadSchedule $workloadSchedule): Response
    {
        return $this->editable($user, $workloadSchedule, Abilities::WORKLOAD_SCHEDULES_UPDATE);
    }

    public function replace(User $user, WorkloadSchedule $workloadSchedule): Response
    {
        return $this->editable($user, $workloadSchedule, Abilities::WORKLOAD_SCHEDULES_REPLACE);
    }

    public function delete(User $user, WorkloadSchedule $workloadSchedule): Response
    {
        return $this->editable($user, $workloadSchedule, Abilities::WORKLOAD_SCHEDULES_DELETE);
    }

    public function restore(User $user, WorkloadSchedule $workloadSchedule): Response
    {
        return $this->editable($user, $workloadSchedule, Abilities::WORKLOAD_SCHEDULES_RESTORE);
    }

    public function forceDelete(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        return false;
    }

    /**
     * Entries in an archived term are read-only, even with the permission.
     */
    private function editable(User $user, WorkloadSchedule $workloadSchedule, string $ability): Response
    {
        if (! $user->can($ability)) {
            return Response::deny();
        }

        return $workloadSchedule->academicTerm?->isArchived()
            ? Response::deny('This entry belongs to an archived term and is read-only.')
            : Response::allow();
    }
}
