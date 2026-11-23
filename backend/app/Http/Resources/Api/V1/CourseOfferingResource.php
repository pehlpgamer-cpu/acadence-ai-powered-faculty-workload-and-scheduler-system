<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CourseOfferingResource extends JsonApiResource
{
    public $attributes = [
        'academic_term_id',
        'course_id',
        'college_section_id',
        'required_minutes',
        'required_room_type_id',
        'exception_reason',
        'scheduled_minutes',
    ];

    public $relationships = [];
}
