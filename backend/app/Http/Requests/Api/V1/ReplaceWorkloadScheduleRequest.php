<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use App\Http\Concerns\NormalizesScheduleTimes;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceWorkloadScheduleRequest extends FormRequest
{
    use NormalizesScheduleTimes;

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
            'time_start' => ['required', 'date_format:H:i:s'],
            'time_end' => ['required', 'date_format:H:i:s', 'after:time_start'],
            'day' => ['required', 'string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'workload_type_id' => ['required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['required', 'integer', 'exists:users,id'],
            'course_id' => ['present', 'nullable', 'uuid', 'exists:courses,id'],
            'room_id' => ['present', 'nullable', 'uuid', 'exists:rooms,id'],
        ];
    }
}
