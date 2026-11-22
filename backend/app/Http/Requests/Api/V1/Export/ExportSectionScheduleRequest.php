<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Export;

use App\Models\AcademicTerm;
use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Year-and-section export. Pick sections, a program, a year level, or a mix: the filters
 * intersect, so "BSIT + 3rd year" means every third-year BSIT section of the term.
 * Authorizes here (not in the controller) so a 403 comes before any 422.
 */
final class ExportSectionScheduleRequest extends FormRequest
{
    public const int MAX_SECTIONS = 200;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Abilities::SCHEDULE_EXPORTS_SECTIONS);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['sometimes', 'integer', 'min:1'],
            'section_ids' => ['sometimes', 'array', 'min:1', 'max:'.self::MAX_SECTIONS],
            'section_ids.*' => [
                'uuid', 'distinct',
                Rule::exists('college_sections', 'id')
                    ->where('academic_term_id', $this->term()->id)
                    ->whereNull('deleted_at'),
            ],
            'program_id' => ['sometimes', 'uuid', Rule::exists('programs', 'id')],
            'college_year' => ['sometimes', 'integer', 'between:1,4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'section_ids.*.exists' => 'Each section must belong to this academic term.',
            'section_ids.max' => 'Export at most '.self::MAX_SECTIONS.' sections at a time.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->hasAny(['section_ids', 'program_id', 'college_year'])) {
                $validator->errors()->add('section_ids', 'Pick sections, a program or a year level.');
            }
        }];
    }

    public function term(): AcademicTerm
    {
        return $this->route('academic_term');
    }

    public function versionId(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }

    /** @return array{section_ids: list<string>|null, program_id: string|null, college_year: int|null} */
    public function selection(): array
    {
        $year = $this->validated('college_year');

        return [
            'section_ids' => $this->validated('section_ids'),
            'program_id' => $this->validated('program_id'),
            'college_year' => $year === null ? null : (int) $year,
        ];
    }
}
