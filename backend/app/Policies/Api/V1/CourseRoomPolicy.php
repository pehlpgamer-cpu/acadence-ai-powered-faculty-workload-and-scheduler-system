<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\CourseRoom;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class CourseRoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::COURSE_ROOMS_INDEX);
    }

    public function view(User $user, CourseRoom $courseRoom): bool
    {
        return $user->can(Abilities::COURSE_ROOMS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::COURSE_ROOMS_CREATE);
    }

    public function update(User $user, CourseRoom $courseRoom): bool
    {
        return $user->can(Abilities::COURSE_ROOMS_UPDATE);
    }

    public function replace(User $user, CourseRoom $courseRoom): bool
    {
        return $user->can(Abilities::COURSE_ROOMS_REPLACE);
    }

    public function delete(User $user, CourseRoom $courseRoom): bool
    {
        return $user->can(Abilities::COURSE_ROOMS_DELETE);
    }

    public function restore(User $user, CourseRoom $courseRoom): bool
    {
        return false;
    }

    public function forceDelete(User $user, CourseRoom $courseRoom): bool
    {
        return false;
    }
}
