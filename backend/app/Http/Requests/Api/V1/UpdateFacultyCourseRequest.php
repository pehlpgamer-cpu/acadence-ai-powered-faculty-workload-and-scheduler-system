<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\FacultyCourse;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFacultyCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $facultyCourse = $this->route('faculty_course');

        return $facultyCourse instanceof FacultyCourse
            && ($this->user()?->can('update', $facultyCourse) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}
