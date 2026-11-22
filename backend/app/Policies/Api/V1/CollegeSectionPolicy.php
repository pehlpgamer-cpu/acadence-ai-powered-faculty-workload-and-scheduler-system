<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\CollegeSection;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class CollegeSectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::COLLEGE_SECTIONS_INDEX);
    }

    public function view(User $user, CollegeSection $collegeSection): bool
    {
        return $user->can(Abilities::COLLEGE_SECTIONS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::COLLEGE_SECTIONS_CREATE);
    }

    public function update(User $user, CollegeSection $collegeSection): bool
    {
        return $user->can(Abilities::COLLEGE_SECTIONS_UPDATE);
    }

    public function replace(User $user, CollegeSection $collegeSection): bool
    {
        return $user->can(Abilities::COLLEGE_SECTIONS_REPLACE);
    }

    public function delete(User $user, CollegeSection $collegeSection): bool
    {
        return $user->can(Abilities::COLLEGE_SECTIONS_DELETE);
    }

    public function restore(User $user, CollegeSection $collegeSection): bool
    {
        return false;
    }

    public function forceDelete(User $user, CollegeSection $collegeSection): bool
    {
        return false;
    }
}
