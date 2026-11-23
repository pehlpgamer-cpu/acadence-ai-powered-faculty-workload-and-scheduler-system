<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\Course;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\Response;

final class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::COURSES_INDEX);
    }

    public function view(User $user, Course $course): bool
    {
        return $user->can(Abilities::COURSES_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::COURSES_CREATE);
    }

    public function update(User $user, Course $course): bool
    {
        return $user->can(Abilities::COURSES_UPDATE);
    }

    public function replace(User $user, Course $course): bool
    {
        return $user->can(Abilities::COURSES_REPLACE);
    }

    public function delete(User $user, Course $course): Response
    {
        if (! $user->can(Abilities::COURSES_DELETE)) {
            return Response::deny();
        }

        if ($course->offerings()->exists()) {
            return Response::deny('This course has term offerings. Remove them first.');
        }

        return DB::table('curriculum_placements')->where('course_id', $course->id)->exists()
            ? Response::deny('This course is part of a curriculum version.')
            : Response::allow();
    }

    public function restore(User $user, Course $course): bool
    {
        return false;
    }

    public function forceDelete(User $user, Course $course): bool
    {
        return false;
    }
}
