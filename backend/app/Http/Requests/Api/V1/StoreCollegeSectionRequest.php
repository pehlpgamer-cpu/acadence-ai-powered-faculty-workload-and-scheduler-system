<?php

namespace App\Http\Requests\Api\V1;

use App\Models\CollegeSection;
use Illuminate\Foundation\Http\FormRequest;

class StoreCollegeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CollegeSection::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'student_quantity' => ['required', 'integer', 'min:0'],
            'section_number' => ['required', 'integer', 'min:1'],
            'college_year' => ['required', 'integer', 'in:1,2,3,4'],
        ];
    }
}

