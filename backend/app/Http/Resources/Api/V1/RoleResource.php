<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class RoleResource extends JsonApiResource
{
    public $attributes = [
        'name',
    ];

    public $relationships = [
        // 'users' => UserResource::class,
        // 'userRoles' => UserRoleResource::class,
    ];
}
