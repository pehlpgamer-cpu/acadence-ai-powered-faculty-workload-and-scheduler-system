<?php

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWorkloadScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WorkloadSchedule::class) ?? false;
    }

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
            'course_id' => ['nullable', 'uuid', 'exists:courses,id'],
            'room_id' => ['nullable', 'uuid', 'exists:rooms,id'],
        ];
    }
}


