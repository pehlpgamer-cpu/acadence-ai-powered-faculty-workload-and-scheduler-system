<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\GenerationProvider;
use Illuminate\Validation\Rule;

final class StartScheduleGenerationRequest extends CheckScheduleGenerationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'provider' => ['sometimes', 'required', Rule::enum(GenerationProvider::class)],
            'api_key' => [Rule::requiredIf(fn () => $this->input('provider') === 'deepseek' && ! $this->filled('deepseek_key_id')),
                'prohibited_unless:provider,deepseek', 'prohibits:deepseek_key_id', 'string', 'max:512', 'regex:/^[!-~]+$/D'],
            'deepseek_key_id' => ['prohibited_unless:provider,deepseek', 'uuid'],
            'request_key' => ['required', 'uuid'],
            'workload_type_id' => ['present', 'nullable', 'uuid', Rule::exists('workload_types', 'id')->withoutTrashed()],
        ];
    }
}
