<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class ProgramResource extends JsonApiResource
{
    public $attributes = [
        'code',
        'name',
    ];

    public $relationships = [];
}
