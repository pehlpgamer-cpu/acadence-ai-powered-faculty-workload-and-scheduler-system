<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Concerns\ValidatesSectionIdentity;
use App\Models\CollegeSection;
use Illuminate\Foundation\Http\FormRequest;

class StoreCollegeSectionRequest extends FormRequest
{
    use ValidatesSectionIdentity;

    public function authorize(): bool
    {
        return $this->user()?->can('create', CollegeSection::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->sectionRules(['required']);
    }
}
