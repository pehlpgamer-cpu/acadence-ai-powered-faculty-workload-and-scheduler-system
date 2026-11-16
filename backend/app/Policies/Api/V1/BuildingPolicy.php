<?php

namespace App\Policies\Api\V1;

use App\Enums\Permission;
use App\Models\Building;
use App\Models\User;

class BuildingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewAnyBuilding->value);
    }

    public function view(User $user, Building $building): bool
    {
        return $user->can(Permission::ViewBuilding->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::CreateBuilding->value);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Building $building): bool
    {
        return $user->can(Permission::UpdateBuilding->value);
    }

    public function replace(User $user, Building $building): bool
    {
        return $user->can(Permission::ReplaceBuilding->value);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Building $building): bool
    {
        return $user->can(Permission::DeleteBuilding->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Building $building): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Building $building): bool
    {
        return false;
    }
}
