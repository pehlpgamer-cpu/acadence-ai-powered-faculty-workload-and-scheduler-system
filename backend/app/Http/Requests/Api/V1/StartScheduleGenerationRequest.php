<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StartScheduleGenerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::SCHEDULE_GENERATION_RUN);
    }

    public function rules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'workload_type_id' => ['required', 'uuid', Rule::exists('workload_types', 'id')->withoutTrashed()],
            'section_ids' => ['nullable', 'array', 'list', 'min:1', 'max:100'],
            'section_ids.*' => ['required', 'uuid', 'distinct', Rule::exists('college_sections', 'id')
                ->where('academic_term_id', $this->route('academic_term')->id)->withoutTrashed()],
        ];
    }
}
