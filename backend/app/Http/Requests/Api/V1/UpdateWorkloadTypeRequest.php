<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;
use App\Models\WorkloadType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkloadTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workloadType = $this->route('workload_type');

        return $workloadType instanceof WorkloadType
            && ($this->user()?->can('update', $workloadType) ?? false);
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('workload_types', 'type')->ignore($this->route('workload_type')?->id)],
        ];
    }
}