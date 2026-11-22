<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Course::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'course_code' => ['required', 'string', 'max:32', Rule::unique('courses', 'course_code')],
            'course_description' => ['required', 'string', 'max:32'],
            'total_hours' => ['required', 'numeric', 'min:0'],
            'weekly_hours' => ['required', 'numeric', 'min:0'],
            'units' => ['required', 'integer', 'min:0'],
            'semester' => ['required', 'integer', 'in:1,2'],
            'college_year' => ['required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
