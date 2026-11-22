<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\Role;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::ROLES_INDEX);
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can(Abilities::ROLES_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::ROLES_CREATE);
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can(Abilities::ROLES_UPDATE);
    }

    public function replace(User $user, Role $role): bool
    {
        return $user->can(Abilities::ROLES_REPLACE);
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can(Abilities::ROLES_DELETE);
    }

    public function restore(User $user, Role $role): bool
    {
        return false;
    }

    public function forceDelete(User $user, Role $role): bool
    {
        return false;
    }
}
