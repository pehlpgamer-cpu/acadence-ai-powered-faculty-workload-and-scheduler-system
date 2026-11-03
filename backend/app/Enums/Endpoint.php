<?php declare(strict_types=1);

namespace App\Enums;

enum Endpoint: string
{
    case Auth = "auth";
    case Buildings = "buildings";
    case Users = "users";
    case Rooms = "rooms";
    case Roles = "roles";
}
