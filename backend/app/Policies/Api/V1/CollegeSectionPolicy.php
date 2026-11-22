<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\CollegeSection;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Auth\Access\Response;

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

    public function update(User $user, CollegeSection $collegeSection): Response
    {
        return $this->editable($user, $collegeSection, Abilities::COLLEGE_SECTIONS_UPDATE);
    }

    public function replace(User $user, CollegeSection $collegeSection): Response
    {
        return $this->editable($user, $collegeSection, Abilities::COLLEGE_SECTIONS_REPLACE);
    }

    public function delete(User $user, CollegeSection $collegeSection): Response
    {
        $editable = $this->editable($user, $collegeSection, Abilities::COLLEGE_SECTIONS_DELETE);

        if ($editable->denied()) {
            return $editable;
        }

        return $collegeSection->offerings()->exists()
            ? Response::deny('This section has course offerings. Remove them first.')
            : Response::allow();
    }

    public function restore(User $user, CollegeSection $collegeSection): bool
    {
        return false;
    }

    public function forceDelete(User $user, CollegeSection $collegeSection): bool
    {
        return false;
    }

    /**
     * Sections in an archived term are read-only, even with the permission.
     */
    private function editable(User $user, CollegeSection $collegeSection, string $ability): Response
    {
        if (! $user->can($ability)) {
            return Response::deny();
        }

        return $collegeSection->academicTerm?->isArchived()
            ? Response::deny('This section belongs to an archived term and is read-only.')
            : Response::allow();
    }
}
