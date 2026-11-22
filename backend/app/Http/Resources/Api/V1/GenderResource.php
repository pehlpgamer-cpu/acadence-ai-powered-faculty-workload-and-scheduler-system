<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class GenderResource extends JsonApiResource
{
    public $attributes = [
        'gender',
    ];

    public $relationships = [
        //'users' => UserResource::class,
    ];
}