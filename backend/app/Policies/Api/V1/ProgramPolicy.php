<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\Program;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::PROGRAMS_INDEX);
    }

    public function view(User $user, Program $program): bool
    {
        return $user->can(Abilities::PROGRAMS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::PROGRAMS_CREATE);
    }

    public function update(User $user, Program $program): bool
    {
        return $user->can(Abilities::PROGRAMS_UPDATE);
    }

    public function replace(User $user, Program $program): bool
    {
        return $user->can(Abilities::PROGRAMS_REPLACE);
    }

    public function delete(User $user, Program $program): bool
    {
        return $user->can(Abilities::PROGRAMS_DELETE);
    }

    public function restore(User $user, Program $program): bool
    {
        return false;
    }

    public function forceDelete(User $user, Program $program): bool
    {
        return false;
    }
}
