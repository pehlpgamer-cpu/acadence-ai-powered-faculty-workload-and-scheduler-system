<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Concerns\ValidatesSectionIdentity;
use App\Models\CollegeSection;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * PATCH: only the fields sent change.
 */
class UpdateCollegeSectionRequest extends FormRequest
{
    use ValidatesSectionIdentity;

    public function authorize(): Response|bool
    {
        $collegeSection = $this->route('college_section');

        return $collegeSection instanceof CollegeSection
            && $this->user() !== null
            ? Gate::inspect('update', $collegeSection)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->sectionRules(['sometimes', 'required']);
    }
}
