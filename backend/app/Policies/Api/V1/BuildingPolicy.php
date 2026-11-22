<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\Building;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class BuildingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::BUILDINGS_INDEX);
    }

    public function view(User $user, Building $building): bool
    {
        return $user->can(Abilities::BUILDINGS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::BUILDINGS_CREATE);
    }

    public function update(User $user, Building $building): bool
    {
        return $user->can(Abilities::BUILDINGS_UPDATE);
    }

    public function replace(User $user, Building $building): bool
    {
        return $user->can(Abilities::BUILDINGS_REPLACE);
    }

    public function delete(User $user, Building $building): bool
    {
        return $user->can(Abilities::BUILDINGS_DELETE);
    }

    public function restore(User $user, Building $building): bool
    {
        return false;
    }

    public function forceDelete(User $user, Building $building): bool
    {
        return false;
    }
}
