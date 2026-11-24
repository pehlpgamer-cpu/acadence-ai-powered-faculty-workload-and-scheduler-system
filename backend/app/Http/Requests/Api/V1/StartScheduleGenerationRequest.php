<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\GenerationProvider;
use App\Services\Scheduling\WorkloadGenerationOptions;
use Illuminate\Validation\Rule;

final class StartScheduleGenerationRequest extends CheckScheduleGenerationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'options' => ['sometimes', 'array:days,start_time,end_time,max_lecture_minutes,max_lab_minutes,weekly_pattern,require_room,move_research,move_other'],
            'options.days' => ['sometimes', 'required', 'array', 'list', 'min:1', 'max:7'],
            'options.days.*' => ['required', 'distinct', Rule::in(WorkloadGenerationOptions::DAYS)],
            'options.start_time' => ['required_with:options.end_time', 'nullable', 'date_format:H:i'],
            'options.end_time' => ['required_with:options.start_time', 'nullable', 'date_format:H:i', 'after:options.start_time'],
            'options.max_lecture_minutes' => ['sometimes', 'required', 'integer', 'between:30,240'],
            'options.max_lab_minutes' => ['sometimes', 'required', 'integer', 'between:30,360'],
            'options.weekly_pattern' => ['sometimes', 'required', Rule::in(['balanced', 'compact', 'spread'])],
            'options.require_room' => ['sometimes', 'required', 'boolean'],
            'options.move_research' => ['sometimes', 'required', 'boolean'],
            'options.move_other' => ['sometimes', 'required', 'boolean'],
            'provider' => ['sometimes', 'required', Rule::enum(GenerationProvider::class)],
            'api_key' => [Rule::requiredIf(fn () => $this->input('provider') === 'deepseek' && ! $this->filled('deepseek_key_id')),
                'prohibited_unless:provider,deepseek', 'prohibits:deepseek_key_id', 'string', 'max:512', 'regex:/^[!-~]+$/D'],
            'deepseek_key_id' => ['prohibited_unless:provider,deepseek', 'uuid'],
            'request_key' => ['required', 'uuid'],
            'workload_type_id' => ['present', 'nullable', 'uuid', Rule::exists('workload_types', 'id')->withoutTrashed()],
        ];
    }
}
