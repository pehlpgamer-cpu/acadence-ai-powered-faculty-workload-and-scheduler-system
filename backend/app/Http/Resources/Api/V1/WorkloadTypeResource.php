<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class WorkloadTypeResource extends JsonApiResource
{
    public $attributes = [
        'type',
    ];

    public $relationships = [
        //'workloadSchedules' => WorkloadScheduleResource::class,
    ];
}