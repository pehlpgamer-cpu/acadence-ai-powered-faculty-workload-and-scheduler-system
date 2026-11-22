<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkloadTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WorkloadType::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:32', Rule::unique('workload_types', 'type')],
        ];
    }
}