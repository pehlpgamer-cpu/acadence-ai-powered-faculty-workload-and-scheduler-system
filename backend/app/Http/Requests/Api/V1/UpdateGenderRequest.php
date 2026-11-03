<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gender' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('genders', 'gender')->ignore($this->route('gender')?->id)],
        ];
    }
}