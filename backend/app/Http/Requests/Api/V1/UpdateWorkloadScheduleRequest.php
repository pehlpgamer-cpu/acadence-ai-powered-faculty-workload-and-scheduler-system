<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;


use App\Models\WorkloadSchedule;
use App\Http\Concerns\LinksScheduleToOffering;
use App\Http\Concerns\NormalizesScheduleTimes;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\AcademicTermStatus;
use Illuminate\Validation\Validator;
class UpdateWorkloadScheduleRequest extends FormRequest
{
    use LinksScheduleToOffering, NormalizesScheduleTimes;

    public function authorize(): Response|bool
    {
        $workloadSchedule = $this->route('workload_schedule');

        return $workloadSchedule instanceof WorkloadSchedule
            && $this->user() !== null
            ? Gate::inspect('update', $workloadSchedule)
            : false;
    }

    public function rules(): array
    {
        return [
            ...$this->offeringLinkRules(['sometimes']),
            // Only active terms accept entries; archived terms are read-only.
            'academic_term_id' => ['sometimes', 'required', 'uuid', Rule::exists('academic_terms', 'id')->where('status', AcademicTermStatus::Active->value)->whereNull('deleted_at')],
            'is_on_site' => ['sometimes', 'required', 'boolean'],
            'is_locked' => ['sometimes', 'boolean'],
            'time_start' => ['sometimes', 'required', 'date_format:H:i:s'],
            'time_end' => ['sometimes', 'required', 'date_format:H:i:s'],
            'day' => ['sometimes', 'required', 'string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'workload_type_id' => ['sometimes', 'required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')->withoutTrashed()],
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
            $this->offeringMatchesTerm(),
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
