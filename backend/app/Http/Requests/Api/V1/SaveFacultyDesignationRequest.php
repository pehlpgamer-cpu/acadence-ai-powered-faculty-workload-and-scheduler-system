<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveFacultyDesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::FACULTY_DESIGNATIONS_MANAGE);
    }

    public function rules(): array
    {
        $unique = Rule::unique('faculty_designations', 'name');
        $designation = $this->route('faculty_designation');

        return ['name' => ['required', 'string', 'max:120', $designation ? $unique->ignore($designation) : $unique]];
    }
}
