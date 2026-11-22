<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\WorkloadSchedule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Schedules are always listed for one explicit term, so terms never mix.
 * Faculty with only the owner grant get their own entries; the server adds that filter.
 * Authorizes here (not in the controller) so a 403 comes before any 422.
 */
class IndexWorkloadScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('viewAny', WorkloadSchedule::class) || $user->can('viewOwn', WorkloadSchedule::class));
    }

    /** True when the list must be narrowed to the signed-in faculty member's own entries. */
    public function ownEntriesOnly(): bool
    {
        return ! $this->user()->can('viewAny', WorkloadSchedule::class);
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
