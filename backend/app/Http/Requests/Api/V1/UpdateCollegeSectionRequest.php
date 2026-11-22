<?php

namespace App\Http\Requests\Api\V1;

use App\Models\CollegeSection;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCollegeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $collegeSection = $this->route('college_section');

        return $collegeSection instanceof CollegeSection
            && ($this->user()?->can('update', $collegeSection) ?? false);
    }

    public function rules(): array
    {
        return [
            'student_quantity' => ['sometimes', 'required', 'integer', 'min:0'],
            'section_number' => ['sometimes', 'required', 'integer', 'min:1'],
            'college_year' => ['sometimes', 'required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
