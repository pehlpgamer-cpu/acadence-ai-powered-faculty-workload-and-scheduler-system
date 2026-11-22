<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CourseOfferingResource extends JsonApiResource
{
    public $attributes = [
        'academic_term_id',
        'course_id',
        'college_section_id',
        'required_minutes',
        'scheduled_minutes',
    ];

    public $relationships = [];
}
