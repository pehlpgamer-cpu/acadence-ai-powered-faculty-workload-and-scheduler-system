<?php

declare(strict_types=1);

namespace App\Policies\Api\V1;

use App\Models\Room;
use App\Models\User;
use App\Permissions\V1\Abilities;

final class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Abilities::ROOMS_INDEX);
    }

    public function view(User $user, Room $room): bool
    {
        return $user->can(Abilities::ROOMS_SHOW);
    }

    public function create(User $user): bool
    {
        return $user->can(Abilities::ROOMS_CREATE);
    }

    public function update(User $user, Room $room): bool
    {
        return $user->can(Abilities::ROOMS_UPDATE);
    }

    public function replace(User $user, Room $room): bool
    {
        return $user->can(Abilities::ROOMS_REPLACE);
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->can(Abilities::ROOMS_DELETE);
    }

    public function restore(User $user, Room $room): bool
    {
        return false;
    }

    public function forceDelete(User $user, Room $room): bool
    {
        return false;
    }
}
