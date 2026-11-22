<?php

namespace App\Http\Requests\Api\V1;


use App\Models\WorkloadSchedule;
use Illuminate\Foundation\Http\FormRequest;
class UpdateWorkloadScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workloadSchedule = $this->route('workload_schedule');

        return $workloadSchedule instanceof WorkloadSchedule
            && ($this->user()?->can('update', $workloadSchedule) ?? false);
    }

    public function rules(): array
    {
        return [
            'is_on_site' => ['sometimes', 'required', 'boolean'],
            'start' => ['sometimes', 'required', 'date_format:H:i:s'],
            'end' => ['sometimes', 'required', 'date_format:H:i:s', 'after:start'],
            'day' => ['sometimes', 'required', 'string', 'max:24', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'time_block_id' => ['sometimes', 'required', 'uuid', 'exists:time_blocks,id'],
            'workload_type_id' => ['sometimes', 'required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['sometimes', 'required', 'uuid', 'exists:users,id'],
            'course_id' => ['sometimes', 'nullable', 'uuid', 'exists:courses,id'],
            'room_id' => ['sometimes', 'nullable', 'uuid', 'exists:rooms,id'],
        ];
    }
}
