<?php

namespace App\Policies\Api\V1;

use App\Models\Building;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Auth\Access\Response;

class BuildingPolicy
{
   

    /**
     * Determine whether the user can create models.
     */
    public function store(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateBuilding);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Building $building): bool
    {
        return $user->tokenCan(Abilities::UpdateBuilding);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Building $building): bool
    {
        return $user->tokenCan(Abilities::DeleteBuilding);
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
