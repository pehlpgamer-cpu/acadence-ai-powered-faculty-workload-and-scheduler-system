<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\CollegeSection;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceCollegeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $collegeSection = $this->route('college_section');

        return $collegeSection instanceof CollegeSection
            && ($this->user()?->can('replace', $collegeSection) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'student_quantity' => ['required', 'integer', 'min:0'],
            'section_number' => ['required', 'integer', 'min:1'],
            'college_year' => ['required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
