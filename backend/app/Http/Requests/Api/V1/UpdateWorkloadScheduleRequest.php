<?php

namespace App\Http\Requests\Api\V1;


use App\Models\WorkloadSchedule;
use App\Http\Concerns\NormalizesScheduleTimes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
class UpdateWorkloadScheduleRequest extends FormRequest
{
    use NormalizesScheduleTimes;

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
            'time_start' => ['sometimes', 'required', 'date_format:H:i:s'],
            'time_end' => ['sometimes', 'required', 'date_format:H:i:s'],
            'day' => ['sometimes', 'required', 'string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'workload_type_id' => ['sometimes', 'required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
            'course_id' => ['sometimes', 'nullable', 'uuid', 'exists:courses,id'],
            'room_id' => ['sometimes', 'nullable', 'uuid', 'exists:rooms,id'],
        ];
    }

    /**
     * PATCH may send only one time, so compare against the stored value.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['time_start', 'time_end'])) {
                    return;
                }

                $schedule = $this->route('workload_schedule');
                $start = $this->input('time_start', $schedule?->time_start);
                $end = $this->input('time_end', $schedule?->time_end);

                if ($start !== null && $end !== null && strtotime((string) $end) <= strtotime((string) $start)) {
                    $validator->errors()->add('time_end', 'The time end field must be a time after time start.');
                }
            },
        ];
    }
}
