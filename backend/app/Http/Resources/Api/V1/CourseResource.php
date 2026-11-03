<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CourseResource extends JsonApiResource
{
    public $attributes = [
        'course_code',
        'course_description',
        'total_hours',
        'weekly_hours',
        'units',
        'semester',
        'college_year',
    ];

    public $relationships = [
        // 'faculty' => UserResource::class,
        // 'rooms' => RoomResource::class,
        // 'facultyCourses' => FacultyCourseResource::class,
        // 'courseRooms' => CourseRoomResource::class,
    ];
}