<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class UserRoleResource extends JsonApiResource
{
    public $attributes = [];

    public $relationships = [
        // 'user' => UserResource::class,
        // 'role' => RoleResource::class,
    ];
}