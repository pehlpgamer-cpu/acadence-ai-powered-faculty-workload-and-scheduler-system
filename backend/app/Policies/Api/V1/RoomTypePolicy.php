<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\RoomType;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class RoomTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::ROOM_TYPES_INDEX);
    }

    public function view(User $user, RoomType $roomType): bool
    {
        return $user->can(Abilities::ROOM_TYPES_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::ROOM_TYPES_CREATE);
    }

    public function update(User $user, RoomType $roomType): bool
    {
        return $user->can(Abilities::ROOM_TYPES_UPDATE);
    }

    public function replace(User $user, RoomType $roomType): bool
    {
        return $user->can(Abilities::ROOM_TYPES_REPLACE);
    }

    public function delete(User $user, RoomType $roomType): bool
    {
        return $user->can(Abilities::ROOM_TYPES_DELETE);
    }

    public function restore(User $user, RoomType $roomType): bool
    {
        return false;
    }

    public function forceDelete(User $user, RoomType $roomType): bool
    {
        return false;
    }
}
