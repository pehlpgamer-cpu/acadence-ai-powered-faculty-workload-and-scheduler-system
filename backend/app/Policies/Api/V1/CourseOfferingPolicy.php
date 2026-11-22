<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\CourseOffering;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Auth\Access\Response;

final class CourseOfferingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::COURSE_OFFERINGS_INDEX);
    }

    public function view(User $user, CourseOffering $courseOffering): bool
    {
        return $user->can(Abilities::COURSE_OFFERINGS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::COURSE_OFFERINGS_CREATE);
    }

    public function update(User $user, CourseOffering $courseOffering): Response
    {
        return $this->editable($user, $courseOffering, Abilities::COURSE_OFFERINGS_UPDATE);
    }

    public function replace(User $user, CourseOffering $courseOffering): Response
    {
        return $this->editable($user, $courseOffering, Abilities::COURSE_OFFERINGS_REPLACE);
    }

    public function delete(User $user, CourseOffering $courseOffering): Response
    {
        $editable = $this->editable($user, $courseOffering, Abilities::COURSE_OFFERINGS_DELETE);

        if ($editable->denied()) {
            return $editable;
        }

        return $courseOffering->workloadSchedules()->exists()
            ? Response::deny('This offering has schedule entries. Remove them first.')
            : Response::allow();
    }

    public function restore(User $user, CourseOffering $courseOffering): bool
    {
        return false;
    }

    public function forceDelete(User $user, CourseOffering $courseOffering): bool
    {
        return false;
    }

    /**
     * Offerings in an archived term are read-only, even with the permission.
     */
    private function editable(User $user, CourseOffering $courseOffering, string $ability): Response
    {
        if (! $user->can($ability)) {
            return Response::deny();
        }

        return $courseOffering->academicTerm?->isArchived()
            ? Response::deny('This offering belongs to an archived term and is read-only.')
            : Response::allow();
    }
}
