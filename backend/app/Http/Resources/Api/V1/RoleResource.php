<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class RoleResource extends JsonApiResource
{
    public $attributes = [
        'role',
    ];

    public $relationships = [
        //'users' => UserResource::class,
        //'userRoles' => UserRoleResource::class,
    ];
}