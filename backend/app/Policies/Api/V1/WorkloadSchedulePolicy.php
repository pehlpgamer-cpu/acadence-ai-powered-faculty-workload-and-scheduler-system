<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Permissions\V1\Abilities;

final class WorkloadSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_INDEX);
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

    public function update(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_UPDATE);
    }

    public function replace(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_REPLACE);
    }

    public function delete(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        return $user->can(Abilities::WORKLOAD_SCHEDULES_DELETE);
    }

    public function restore(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        return false;
    }

    public function forceDelete(User $user, WorkloadSchedule $workloadSchedule): bool
    {
        return false;
    }
}
