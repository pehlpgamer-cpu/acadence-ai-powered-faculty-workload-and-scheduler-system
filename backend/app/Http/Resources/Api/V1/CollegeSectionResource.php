<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class CollegeSectionResource extends JsonApiResource
{
    public $attributes = [
        'academic_term_id',
        'program_id',
        'curriculum_version_id',
        'label',
        'college_year',
        'section_number',
        'section_code',
        'student_quantity',
    ];

    public $relationships = [];
}