<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CourseRoomResource extends JsonApiResource
{
    public $attributes = [
        'priority',
    ];

    public $relationships = [
        // 'course' => CourseResource::class,
        // 'room' => RoomResource::class,
    ];
}