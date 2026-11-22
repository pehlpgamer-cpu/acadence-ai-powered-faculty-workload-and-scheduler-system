<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\AcademicTerm;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Auth\Access\Response;

final class AcademicTermPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::ACADEMIC_TERMS_INDEX);
    }

    public function view(User $user, AcademicTerm $academicTerm): bool
    {
        return $user->can(Abilities::ACADEMIC_TERMS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::ACADEMIC_TERMS_CREATE);
    }

    public function update(User $user, AcademicTerm $academicTerm): Response
    {
        return $this->editable($user, $academicTerm, Abilities::ACADEMIC_TERMS_UPDATE);
    }

    public function replace(User $user, AcademicTerm $academicTerm): Response
    {
        return $this->editable($user, $academicTerm, Abilities::ACADEMIC_TERMS_REPLACE);
    }

    public function delete(User $user, AcademicTerm $academicTerm): Response
    {
        $editable = $this->editable($user, $academicTerm, Abilities::ACADEMIC_TERMS_DELETE);

        if ($editable->denied()) {
            return $editable;
        }

        return $academicTerm->workloadSchedules()->exists()
            ? Response::deny('This term has schedule entries and cannot be deleted. Archive it instead.')
            : Response::allow();
    }

    public function archive(User $user, AcademicTerm $academicTerm): Response
    {
        if (! $user->can(Abilities::ACADEMIC_TERMS_ARCHIVE)) {
            return Response::deny();
        }

        return $academicTerm->isArchived()
            ? Response::deny('This term is already archived.')
            : Response::allow();
    }

    public function reopen(User $user, AcademicTerm $academicTerm): Response
    {
        if (! $user->can(Abilities::ACADEMIC_TERMS_REOPEN)) {
            return Response::deny();
        }

        return $academicTerm->isArchived()
            ? Response::allow()
            : Response::deny('Only archived terms can be reopened.');
    }

    public function restore(User $user, AcademicTerm $academicTerm): bool
    {
        return false;
    }

    public function forceDelete(User $user, AcademicTerm $academicTerm): bool
    {
        return false;
    }

    /**
     * Archived terms are read-only, even for users holding the permission.
     */
    private function editable(User $user, AcademicTerm $academicTerm, string $ability): Response
    {
        if (! $user->can($ability)) {
            return Response::deny();
        }

        return $academicTerm->isArchived()
            ? Response::deny('Archived terms are read-only. Reopen the term to correct it.')
            : Response::allow();
    }
}
