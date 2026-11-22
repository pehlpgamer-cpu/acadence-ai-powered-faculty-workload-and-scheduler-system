<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class WorkloadScheduleResource extends JsonApiResource
{
    public $attributes = [
        'academic_term_id',
        'is_on_site',
        'is_locked',
        'time_start',
        'time_end',
        'day',
        'workload_type_id',
        'faculty_id',
        'course_id',
        'course_offering_id',
        'room_id',
    ];

    public $relationships = [
        // 'workloadType' => WorkloadTypeResource::class,
        // 'faculty' => UserResource::class,
        // 'course' => CourseResource::class,
        // 'room' => RoomResource::class,
    ];
}
