<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use App\Enums\AcademicTermStatus;
use App\Models\CollegeSection;
use App\Models\CourseOffering;
use App\Services\CurriculumOfferings;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared offering rules for store / PATCH / PUT.
 * - The term is fixed once created: an offering never moves between terms.
 * - The section must belong to that term.
 * - One course is offered to a given section at most once per term.
 * - Once scheduled, course and section stay put so entries never point at the wrong class.
 */
trait ValidatesCourseOffering
{
    /**
     * @param  list<string>  $presence  ['required'] or ['sometimes', 'required']
     * @return array<string, array<mixed>>
     */
    protected function offeringRules(array $presence, bool $creating): array
    {
        return [
            'academic_term_id' => $creating
                ? ['required', 'uuid', Rule::exists('academic_terms', 'id')
                    ->where('status', AcademicTermStatus::Active->value)->whereNull('deleted_at')]
                : ['prohibited'],
            'course_id' => [...$presence, 'uuid', Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'college_section_id' => [...$presence, 'uuid', Rule::exists('college_sections', 'id')->whereNull('deleted_at')],
            'exception_reason' => ['sometimes', 'nullable', 'string', 'max:500'],
            'required_room_type_id' => ['nullable', 'uuid', Rule::exists('room_types', 'id')->withoutTrashed()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_term_id.prohibited' => 'An offering cannot move to another term. Create a new offering instead.',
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

                $offering = $this->route('course_offering');
                $offering = $offering instanceof CourseOffering ? $offering : null;

                $termId = $offering?->academic_term_id ?? $this->input('academic_term_id');
                $courseId = $this->input('course_id', $offering?->course_id);
                $sectionId = $this->input('college_section_id', $offering?->college_section_id);

                $section = CollegeSection::query()
                    ->whereKey($sectionId)
                    ->where('academic_term_id', $termId)
                    ->first();

                if ($section === null) {
                    $validator->errors()->add('college_section_id', 'The section must belong to the same academic term.');

                    return;
                }

                $moved = $offering !== null
                    && ($courseId !== $offering->course_id || $sectionId !== $offering->college_section_id);

                if ($moved && $offering->workloadSchedules()->withTrashed()->exists()) {
                    $validator->errors()->add('course_id', 'This offering already has schedule entries, so its course and section can no longer change.');

                    return;
                }

                if (! CurriculumOfferings::matchingCourses($section)->whereKey($courseId)->exists() &&
                    trim((string) $this->input('exception_reason', $moved ? null : $offering?->exception_reason)) === '') {
                    $validator->errors()->add('exception_reason', 'Explain why this course is offered outside the section curriculum.');
                }

                $duplicate = CourseOffering::query()
                    ->where('course_id', $courseId)
                    ->where('college_section_id', $sectionId)
                    ->when($offering, fn ($query) => $query->whereKeyNot($offering->getKey()))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('course_id', 'This course is already offered to that section in this term.');
                }
            },
        ];
    }
}
