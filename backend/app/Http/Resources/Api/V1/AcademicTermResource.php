<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class AcademicTermResource extends JsonApiResource
{
    public $attributes = [
        'academic_year',
        'semester',
        'start_date',
        'end_date',
        'status',
        'archived_at',
    ];

    public $relationships = [];
}
