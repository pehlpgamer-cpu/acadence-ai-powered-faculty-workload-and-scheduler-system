<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Role::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:32', Rule::unique('roles', 'name')->where('guard_name', 'web')],
        ];
    }
}
