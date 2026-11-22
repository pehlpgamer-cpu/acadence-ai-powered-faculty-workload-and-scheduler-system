<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AssignFacultyDesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::FACULTY_DESIGNATIONS_ASSIGN);
    }

    public function rules(): array
    {
        return [
            'faculty_designation_id' => ['required', 'uuid', Rule::exists('faculty_designations', 'id')->withoutTrashed()],
        ];
    }
}
