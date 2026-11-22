<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Concerns\ValidatesCourse;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceCourseRequest extends FormRequest
{
    use ValidatesCourse;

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
        return $this->courseRules(['required']);
    }
}
