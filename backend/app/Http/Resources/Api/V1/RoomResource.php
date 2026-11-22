<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class RoomResource extends JsonApiResource
{
    public $attributes = [
        'name',
        'capacity',
    ];

    public $relationships = [
        // 'building' => BuildingResource::class,
        // 'roomType' => RoomTypeResource::class,
        // 'courses' => CourseResource::class,
        // 'courseRooms' => CourseRoomResource::class,
    ];
}
