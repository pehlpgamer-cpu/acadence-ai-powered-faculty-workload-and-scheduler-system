<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('update', $course) ?? false);
    }

    public function rules(): array
    {
        return [
            'course_code' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('courses', 'course_code')->ignore($this->route('course')?->id)],
            'course_description' => ['sometimes', 'required', 'string', 'max:32'],
            'total_hours' => ['sometimes', 'required', 'numeric', 'min:0'],
            'weekly_hours' => ['sometimes', 'required', 'numeric', 'min:0'],
            'units' => ['sometimes', 'required', 'integer', 'min:0'],
            'semester' => ['sometimes', 'required', 'integer', 'in:1,2'],
            'college_year' => ['sometimes', 'required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
