<?php

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use App\Http\Concerns\NormalizesScheduleTimes;
use Illuminate\Foundation\Http\FormRequest;

class StoreWorkloadScheduleRequest extends FormRequest
{
    use NormalizesScheduleTimes;

    public function authorize(): bool
    {
        return $this->user()?->can('create', WorkloadSchedule::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'is_on_site' => ['required', 'boolean'],
            'time_start' => ['required', 'date_format:H:i:s'],
            'time_end' => ['required', 'date_format:H:i:s', 'after:time_start'],
            'day' => ['required', 'string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'workload_type_id' => ['required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['required', 'integer', 'exists:users,id'],
            'course_id' => ['nullable', 'uuid', 'exists:courses,id'],
            'room_id' => ['nullable', 'uuid', 'exists:rooms,id'],
        ];
    }
}


