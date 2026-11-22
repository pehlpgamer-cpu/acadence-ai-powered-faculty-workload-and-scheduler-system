<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\User;
use App\Permissions\V1\Abilities;

final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::USERS_INDEX);
    }

    public function view(User $user, User $model): bool
    {
        if ($user->can(Abilities::USERS_SHOW)) {
            return true;
        }

        // Scoped grant: BOTH the owner permission AND being that user are required.
        return $user->can(Abilities::USERS_OWNER_SHOW) && $user->is($model);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::USERS_CREATE);
    }

    public function update(User $user, User $model): bool
    {
        if ($user->can(Abilities::USERS_UPDATE)) {
            return true;
        }

        return $user->can(Abilities::USERS_OWNER_UPDATE) && $user->is($model);
    }

    public function replace(User $user, User $model): bool
    {
        if ($user->can(Abilities::USERS_REPLACE)) {
            return true;
        }

        return $user->can(Abilities::USERS_OWNER_REPLACE) && $user->is($model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->can(Abilities::USERS_DELETE);
    }

    public function restore(User $user, User $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }
}
