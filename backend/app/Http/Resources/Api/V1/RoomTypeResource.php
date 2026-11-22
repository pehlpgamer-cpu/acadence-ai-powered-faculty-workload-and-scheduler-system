<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class RoomTypeResource extends JsonApiResource
{
    public $attributes = [
        'type',
    ];

    public $relationships = [
        // 'rooms' => RoomResource::class,
    ];
}