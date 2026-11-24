<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\User;

use App\Models\User;
use App\Http\Concerns\ValidatesUserProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplaceUserRequest extends FormRequest
{
    use ValidatesUserProfile;
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User
            && ($this->user()?->can('replace', $user) ?? false);
    }

    public function rules(): array
    {
        return [
            ...$this->userProfileRules($this->user()?->can('users.replace') ?? false),
            'name' => ['required_without:first_name', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:128',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => ['required', 'string', 'min:8', 'max:256'],
        ];
    }
}
