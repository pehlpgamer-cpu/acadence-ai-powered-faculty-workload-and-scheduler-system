<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceGenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $gender = $this->route('gender');

        return $gender instanceof Gender
            && ($this->user()?->can('replace', $gender) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'gender' => ['required', 'string', 'max:64', Rule::unique('genders', 'gender')->ignore($this->route('gender'))],
        ];
    }
}
