<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceWorkloadTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workloadType = $this->route('workload_type');

        return $workloadType instanceof WorkloadType
            && ($this->user()?->can('replace', $workloadType) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:32', Rule::unique('workload_types', 'type')->ignore($this->route('workload_type'))],
        ];
    }
}
