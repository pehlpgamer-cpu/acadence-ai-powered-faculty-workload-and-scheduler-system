<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckScheduleGenerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::SCHEDULE_GENERATION_RUN);
    }

    public function rules(): array
    {
        return [
            'all_types' => ['sometimes', 'boolean'],
            'move_research' => ['sometimes', 'boolean'],
            'move_other' => ['sometimes', 'boolean'],
            'section_ids' => ['nullable', 'array', 'list', 'min:1', 'max:100'],
            'section_ids.*' => ['required', 'uuid', 'distinct', Rule::exists('college_sections', 'id')
                ->where('academic_term_id', $this->route('academic_term')->id)->withoutTrashed()],
        ];
    }
}
