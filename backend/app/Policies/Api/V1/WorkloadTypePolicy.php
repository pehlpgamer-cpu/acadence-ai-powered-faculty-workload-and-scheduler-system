<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\WorkloadType;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class WorkloadTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::WORKLOAD_TYPES_INDEX);
    }

    public function view(User $user, WorkloadType $workloadType): bool
    {
        return $user->can(Abilities::WORKLOAD_TYPES_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::WORKLOAD_TYPES_CREATE);
    }

    public function update(User $user, WorkloadType $workloadType): bool
    {
        return $user->can(Abilities::WORKLOAD_TYPES_UPDATE);
    }

    public function replace(User $user, WorkloadType $workloadType): bool
    {
        return $user->can(Abilities::WORKLOAD_TYPES_REPLACE);
    }

    public function delete(User $user, WorkloadType $workloadType): bool
    {
        return $user->can(Abilities::WORKLOAD_TYPES_DELETE);
    }

    public function restore(User $user, WorkloadType $workloadType): bool
    {
        return false;
    }

    public function forceDelete(User $user, WorkloadType $workloadType): bool
    {
        return false;
    }
}
