<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Concerns\ValidatesCourse;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PATCH: only the fields sent change.
 */
class UpdateCourseRequest extends FormRequest
{
    use ValidatesCourse;

    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('update', $course) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->courseRules(['sometimes', 'required']);
    }
}
