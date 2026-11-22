<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CourseResource extends JsonApiResource
{
    public $attributes = [
        'course_code',
        'course_description',
        'lecture_minutes',
        'laboratory_minutes',
        'weekly_minutes',
        'total_minutes',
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