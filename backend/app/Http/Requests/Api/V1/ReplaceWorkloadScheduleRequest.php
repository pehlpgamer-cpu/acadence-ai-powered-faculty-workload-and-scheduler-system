<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceWorkloadScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workloadSchedule = $this->route('workload_schedule');

        return $workloadSchedule instanceof WorkloadSchedule
            && ($this->user()?->can('replace', $workloadSchedule) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'is_on_site' => ['required', 'boolean'],
            'start' => ['required', 'date_format:H:i:s'],
            'end' => ['required', 'date_format:H:i:s', 'after:start'],
            'day' => ['required', 'string', 'max:24', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'time_block_id' => ['required', 'uuid', 'exists:time_blocks,id'],
            'workload_type_id' => ['required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['required', 'uuid', 'exists:users,id'],
            'course_id' => ['present', 'nullable', 'uuid', 'exists:courses,id'],
            'room_id' => ['present', 'nullable', 'uuid', 'exists:rooms,id'],
        ];
    }
}
