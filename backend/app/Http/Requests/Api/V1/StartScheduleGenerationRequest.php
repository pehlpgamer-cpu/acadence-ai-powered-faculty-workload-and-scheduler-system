<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Services\Scheduling\GenerationProvider;
use Illuminate\Validation\Rule;

final class StartScheduleGenerationRequest extends CheckScheduleGenerationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'provider' => ['sometimes', 'required', Rule::enum(GenerationProvider::class)],
            'api_key' => ['required_if:provider,deepseek', 'prohibited_unless:provider,deepseek', 'string', 'max:512', 'regex:/^[!-~]+$/D'],
            'request_key' => ['required', 'uuid'],
            'workload_type_id' => ['present', 'nullable', 'uuid', Rule::exists('workload_types', 'id')->withoutTrashed()],
        ];
    }
}
