<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\FacultyCourse;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class FacultyCoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::FACULTY_COURSES_INDEX);
    }

    public function view(User $user, FacultyCourse $facultyCourse): bool
    {
        return $user->can(Abilities::FACULTY_COURSES_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::FACULTY_COURSES_CREATE);
    }

    public function update(User $user, FacultyCourse $facultyCourse): bool
    {
        return $user->can(Abilities::FACULTY_COURSES_UPDATE);
    }

    public function replace(User $user, FacultyCourse $facultyCourse): bool
    {
        return $user->can(Abilities::FACULTY_COURSES_REPLACE);
    }

    public function delete(User $user, FacultyCourse $facultyCourse): bool
    {
        return $user->can(Abilities::FACULTY_COURSES_DELETE);
    }

    public function restore(User $user, FacultyCourse $facultyCourse): bool
    {
        return false;
    }

    public function forceDelete(User $user, FacultyCourse $facultyCourse): bool
    {
        return false;
    }
}
