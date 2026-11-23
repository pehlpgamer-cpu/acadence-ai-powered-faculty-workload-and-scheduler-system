<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use App\Enums\AcademicTermStatus;
use App\Models\CollegeSection;
use App\Models\CurriculumVersion;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared section rules for store / PATCH / PUT. A section's identity is
 * term + program + year + code; PATCH falls back to stored values.
 */
trait ValidatesSectionIdentity
{
    use UppercasesInput;

    protected function uppercaseFields(): array
    {
        return ['section_code'];
    }

    /**
     * @param  list<string>  $presence  ['required'] or ['sometimes', 'required']
     * @return array<string, array<mixed>>
     */
    protected function sectionRules(array $presence): array
    {
        return [
            // Only active terms accept sections; archived terms are read-only.
            'academic_term_id' => [...$presence, 'uuid', Rule::exists('academic_terms', 'id')
                ->where('status', AcademicTermStatus::Active->value)->whereNull('deleted_at')],
            'program_id' => [...$presence, 'uuid', Rule::exists('programs', 'id')->whereNull('deleted_at')],
            'curriculum_version_id' => ['sometimes', 'required', 'uuid'],
            'college_year' => [...$presence, 'integer', 'in:1,2,3,4'],
            'section_number' => [...$presence, 'integer', 'min:1', 'max:99'],
            'section_code' => [...$presence, 'string', 'max:8', 'regex:/^[A-Z0-9]+$/'],
            // Non-negative head count, later used for room-capacity checks.
            'student_quantity' => [...$presence, 'integer', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $section = $this->route('college_section');
                $section = $section instanceof CollegeSection ? $section : null;

                $termId = $this->input('academic_term_id', $section?->academic_term_id);
                $programId = $this->input('program_id', $section?->program_id);
                $curriculumId = $this->input('curriculum_version_id', $section?->curriculum_version_id);
                $year = (int) $this->input('college_year', $section?->college_year);
                if ($section !== null && ($termId !== $section->academic_term_id
                    || $programId !== $section->program_id || $year !== $section->college_year
                    || $curriculumId !== $section->curriculum_version_id)
                    && $section->offerings()->withTrashed()->exists()) {
                    $validator->errors()->add($termId !== $section->academic_term_id ? 'academic_term_id' : 'curriculum_version_id',
                        'The term, program, year, and curriculum are fixed once the section has offerings.');

                    return;
                }

                $published = CurriculumVersion::query()->where('program_id', $programId)->where('status', 'published');
                if ($curriculumId !== null) {
                    $valid = (clone $published)->whereKey($curriculumId)->exists()
                        || ($curriculumId === $section?->curriculum_version_id && $programId === $section?->program_id);
                    if (! $valid) {
                        $validator->errors()->add('curriculum_version_id', 'Choose a published curriculum for this program.');
                    }
                } elseif ($section === null || $published->exists()) {
                    $validator->errors()->add('curriculum_version_id', 'Choose a published curriculum for this section.');
                }

                $duplicate = CollegeSection::query()
                    ->where('academic_term_id', $termId)
                    ->where('program_id', $this->input('program_id', $section?->program_id))
                    ->where('college_year', (int) $this->input('college_year', $section?->college_year))
                    ->where('section_code', $this->input('section_code', $section?->section_code))
                    ->when($section, fn ($query) => $query->whereKeyNot($section->getKey()))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('section_code', 'This section already exists for that program, year and term.');
                }
            },
        ];
    }
}
