<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\Gender;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class GenderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::GENDERS_INDEX);
    }

    public function view(User $user, Gender $gender): bool
    {
        return $user->can(Abilities::GENDERS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::GENDERS_CREATE);
    }

    public function update(User $user, Gender $gender): bool
    {
        return $user->can(Abilities::GENDERS_UPDATE);
    }

    public function replace(User $user, Gender $gender): bool
    {
        return $user->can(Abilities::GENDERS_REPLACE);
    }

    public function delete(User $user, Gender $gender): bool
    {
        return $user->can(Abilities::GENDERS_DELETE);
    }

    public function restore(User $user, Gender $gender): bool
    {
        return false;
    }

    public function forceDelete(User $user, Gender $gender): bool
    {
        return false;
    }
}
