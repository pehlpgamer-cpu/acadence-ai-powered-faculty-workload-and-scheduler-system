<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Concerns\ValidatesSectionIdentity;
use App\Models\CollegeSection;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * PUT: full replacement, so every field is required.
 */
class ReplaceCollegeSectionRequest extends FormRequest
{
    use ValidatesSectionIdentity;

    public function authorize(): Response|bool
    {
        $collegeSection = $this->route('college_section');

        return $collegeSection instanceof CollegeSection
            && $this->user() !== null
            ? Gate::inspect('replace', $collegeSection)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->sectionRules(['required']);
    }
}
