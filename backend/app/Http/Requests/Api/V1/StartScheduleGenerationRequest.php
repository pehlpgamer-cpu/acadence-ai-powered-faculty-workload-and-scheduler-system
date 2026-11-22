<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

final class StartScheduleGenerationRequest extends CheckScheduleGenerationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'request_key' => ['required', 'uuid'],
            'workload_type_id' => ['required', 'uuid', Rule::exists('workload_types', 'id')->withoutTrashed()],
        ];
    }
}
