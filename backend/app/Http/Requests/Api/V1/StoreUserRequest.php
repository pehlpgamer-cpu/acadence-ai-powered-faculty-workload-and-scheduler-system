<?php

namespace App\Http\Requests\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:128', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:256'],
            'first_name' => ['required', 'string', 'max:32'],
            'middle_name' => ['nullable', 'string', 'max:32'],
            'last_name' => ['required', 'string', 'max:32'],
            'major' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['required', 'date'],
            'workload_hours' => ['required', 'integer', 'min:0'],
            'overload_priority' => ['required', 'integer', 'min:0'],
            'approved_at' => ['nullable', 'date'],
            'gender_id' => ['required', 'uuid', 'exists:genders,id'],
            'faculty_designation_id' => ['nullable', 'uuid'],
        ];
    }
}
