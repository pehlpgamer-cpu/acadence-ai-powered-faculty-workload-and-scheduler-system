<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use App\Http\Concerns\LinksScheduleToOffering;
use App\Http\Concerns\NormalizesScheduleTimes;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;
use App\Enums\AcademicTermStatus;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceWorkloadScheduleRequest extends FormRequest
{
    use LinksScheduleToOffering, NormalizesScheduleTimes;

    public function authorize(): Response|bool
    {
        $workloadSchedule = $this->route('workload_schedule');

        return $workloadSchedule instanceof WorkloadSchedule
            && $this->user() !== null
            ? Gate::inspect('replace', $workloadSchedule)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->offeringLinkRules(['present']),
            // Only active terms accept entries; archived terms are read-only.
            'academic_term_id' => ['required', 'uuid', Rule::exists('academic_terms', 'id')->where('status', AcademicTermStatus::Active->value)->whereNull('deleted_at')],
            'is_on_site' => ['required', 'boolean'],
            'is_locked' => ['sometimes', 'boolean'],
            'time_start' => ['required', 'date_format:H:i:s'],
            'time_end' => ['required', 'date_format:H:i:s', 'after:time_start'],
            'day' => ['required', 'string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'workload_type_id' => ['required', 'uuid', 'exists:workload_types,id'],
            'faculty_id' => ['required', 'integer', Rule::exists('users', 'id')->withoutTrashed()],
            'room_id' => ['present', 'nullable', 'uuid', 'exists:rooms,id'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [$this->offeringMatchesTerm()];
    }
}
