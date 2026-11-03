<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CollegeSectionResource extends JsonApiResource
{
    public $attributes = [
        'student_quantity',
        'section_number',
        'college_year',
    ];

    public $relationships = [];
}