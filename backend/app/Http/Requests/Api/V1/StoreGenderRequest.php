<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;


use App\Models\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Gender::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'gender' => ['required', 'string', 'max:64', Rule::unique('genders', 'gender')],
        ];
    }
}