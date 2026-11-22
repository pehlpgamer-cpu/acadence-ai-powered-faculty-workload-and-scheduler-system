<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\CourseOffering;

use App\Http\Concerns\ValidatesCourseOffering;
use App\Models\CourseOffering;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * PATCH: change the course or section of an unscheduled offering.
 */
class UpdateCourseOfferingRequest extends FormRequest
{
    use ValidatesCourseOffering;

    public function authorize(): Response|bool
    {
        $courseOffering = $this->route('course_offering');

        return $courseOffering instanceof CourseOffering
            && $this->user() !== null
            ? Gate::inspect('update', $courseOffering)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->offeringRules(['sometimes', 'required'], creating: false);
    }
}
