<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;

final class SaveWorkloadPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::WORKLOAD_POLICIES_MANAGE);
    }

    public function rules(): array
    {
        return [
            'teaching_limit' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'research_limit' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'teaching_unit' => ['required', 'string', 'max:40'],
            'research_unit' => ['required', 'string', 'max:40'],
            'credit_conversion_rules' => ['present', 'nullable', 'string', 'max:4000'],
            'teaching_per_scheduled_hour' => ['nullable', 'numeric', 'decimal:0,4', 'between:0,999999.9999'],
            'teaching_per_course_unit' => ['nullable', 'numeric', 'decimal:0,4', 'between:0,999999.9999'],
        ];
    }
}
