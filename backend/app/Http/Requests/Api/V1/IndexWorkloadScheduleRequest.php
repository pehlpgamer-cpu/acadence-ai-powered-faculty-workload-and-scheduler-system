<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Schedules are always listed for one explicit term, so terms never mix.
 * Authorizes here (not in the controller) so a 403 comes before any 422.
 */
class IndexWorkloadScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', WorkloadSchedule::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter.academic_term_id' => ['required', 'uuid', 'exists:academic_terms,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filter.academic_term_id.required' => 'Pick an academic term: filter[academic_term_id] is required.',
        ];
    }
}
