<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;

final class SaveResearchActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::RESEARCH_ACTIVITIES_MANAGE);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'credited_workload' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'blocks' => ['present', 'array', 'list', 'max:100'],
            'blocks.*' => ['required', 'array:day,time_start,time_end'],
            'blocks.*.day' => ['required', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'blocks.*.time_start' => ['required', 'date_format:H:i'],
            'blocks.*.time_end' => ['required', 'date_format:H:i', 'after:blocks.*.time_start'],
        ];
    }
}
