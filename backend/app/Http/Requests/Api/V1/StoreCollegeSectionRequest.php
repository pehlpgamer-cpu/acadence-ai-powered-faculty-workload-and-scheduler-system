<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollegeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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

