<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class FacultyCourseResource extends JsonApiResource
{
    public $attributes = [];

    public $relationships = [
        // 'faculty' => UserResource::class,
        // 'course' => CourseResource::class,
    ];
}