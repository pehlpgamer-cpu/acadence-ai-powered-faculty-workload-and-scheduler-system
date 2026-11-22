<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class BuildingResource extends JsonApiResource
{
    /**
     * The resource's attributes.
     */
    public $attributes = [
        'name',
        'floors',
        'rooms',
        'google_map_link'
    ];

    /**
     * The resource's relationships.
     */
    public $relationships = [
        //'assignedRooms' => RoomResource::class,
    ];
}
