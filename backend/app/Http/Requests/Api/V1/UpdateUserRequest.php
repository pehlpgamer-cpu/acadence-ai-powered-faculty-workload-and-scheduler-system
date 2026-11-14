<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }

    public function rules(): array
    {
        return [
            'email' => ['sometimes', 'required', 'email', 'max:128', Rule::unique('users', 'email')->ignore($this->route('user')?->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'max:256'],
            'first_name' => ['sometimes', 'required', 'string', 'max:32'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:32'],
            'last_name' => ['sometimes', 'required', 'string', 'max:32'],
            'major' => ['sometimes', 'nullable', 'string', 'max:255'],
            'birth_date' => ['sometimes', 'required', 'date'],
            'workload_hours' => ['sometimes', 'required', 'integer', 'min:0'],
            'overload_priority' => ['sometimes', 'required', 'integer', 'min:0'],
            'approved_at' => ['sometimes', 'nullable', 'date'],
            'gender_id' => ['sometimes', 'required', 'uuid', 'exists:genders,id'],
            'faculty_designation_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }
}
