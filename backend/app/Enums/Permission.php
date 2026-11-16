<?php

declare(strict_types=1);

namespace App\Enums;

enum Permission: string
{
    case ViewAnyUser = 'users.viewAny';
    case ViewUser = 'users.view';
    case CreateUser = 'users.create';
    case ReplaceUser = 'users.replace';
    case UpdateUser = 'users.update';
    case DeleteUser = 'users.delete';

    case ViewAnyBuilding = 'buildings.viewAny';
    case ViewBuilding = 'buildings.view';
    case CreateBuilding = 'buildings.create';
    case ReplaceBuilding = 'buildings.replace';
    case UpdateBuilding = 'buildings.update';
    case DeleteBuilding = 'buildings.delete';
}
