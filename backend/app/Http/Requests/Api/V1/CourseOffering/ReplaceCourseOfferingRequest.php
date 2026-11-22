<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\CourseOffering;

use App\Http\Concerns\ValidatesCourseOffering;
use App\Models\CourseOffering;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * PUT: course and section are both required; the term never changes.
 */
class ReplaceCourseOfferingRequest extends FormRequest
{
    use ValidatesCourseOffering;

    public function authorize(): Response|bool
    {
        $courseOffering = $this->route('course_offering');

        return $courseOffering instanceof CourseOffering
            && $this->user() !== null
            ? Gate::inspect('replace', $courseOffering)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->offeringRules(['required'], creating: false);
    }
}
