<?php

namespace App\Http\Requests\Api\V1;


use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gender' => ['required', 'string', 'max:64', Rule::unique('genders', 'gender')],
        ];
    }
}