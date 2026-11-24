<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\User;

use App\Models\User;
use App\Http\Concerns\ValidatesUserProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    use ValidatesUserProfile;
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            ...$this->userProfileRules(true),
            'name' => ['required_without:first_name', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:128', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:256'],
            // Only users.create holders reach this, so role assignment is a trusted workflow.
            'role' => ['sometimes', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
    }
}
