<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use App\Http\Concerns\ValidatesNewPassword;
use App\Http\Concerns\ValidatesUserProfile;
use Illuminate\Foundation\Http\FormRequest;

class RegisterUserRequest extends FormRequest
{
    use ValidatesUserProfile;
    use ValidatesNewPassword;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->userProfileRules(false),
            'name' => ['required_without:first_name', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:128', 'unique:users,email'],
            'device_name' => ['sometimes', 'string', 'max:255'],
            'password' => $this->newPasswordRules(),
        ];
    }
}
