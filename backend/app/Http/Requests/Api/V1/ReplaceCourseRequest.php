<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('replace', $course) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'course_code' => ['required', 'string', 'max:32', Rule::unique('courses', 'course_code')->ignore($this->route('course'))],
            'course_description' => ['required', 'string', 'max:32'],
            'total_hours' => ['required', 'numeric', 'min:0'],
            'weekly_hours' => ['required', 'numeric', 'min:0'],
            'units' => ['required', 'integer', 'min:0'],
            'semester' => ['required', 'integer', 'in:1,2'],
            'college_year' => ['required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
