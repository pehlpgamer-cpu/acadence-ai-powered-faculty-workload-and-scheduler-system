<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $gender = $this->route('gender');

        return $gender instanceof Gender
            && ($this->user()?->can('update', $gender) ?? false);
    }

    public function rules(): array
    {
        return [
            'gender' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('genders', 'gender')->ignore($this->route('gender')?->id)],
        ];
    }
}