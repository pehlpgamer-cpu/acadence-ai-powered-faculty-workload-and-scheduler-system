<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use Illuminate\Validation\Rule;

/**
 * Shared course rules for store / PATCH / PUT. Contact time is whole minutes
 * per week, kept separately for lecture and laboratory.
 */
trait ValidatesCourse
{
    use UppercasesInput;

    protected function uppercaseFields(): array
    {
        return ['course_code'];
    }

    /**
     * @param  list<string>  $presence  ['required'] or ['sometimes', 'required']
     * @return array<string, array<mixed>>
     */
    protected function courseRules(array $presence): array
    {
        return [
            'course_code' => [...$presence, 'string', 'max:32', 'regex:/^[A-Z0-9][A-Z0-9 \-]*$/',
                Rule::unique('courses', 'course_code')->whereNull('deleted_at')->ignore($this->route('course'))],
            'course_description' => [...$presence, 'string', 'max:255'],
            'units' => [...$presence, 'integer', 'min:0', 'max:12'],
            'lecture_minutes' => [...$presence, 'integer', 'min:0', 'max:3000'],
            'laboratory_minutes' => [...$presence, 'integer', 'min:0', 'max:3000'],
            'total_minutes' => [...$presence, 'integer', 'min:0', 'max:60000'],
            // 3 = summer, matching academic term semesters.
            'semester' => ['sometimes', 'nullable', 'integer', 'in:1,2,3'],
            'college_year' => ['sometimes', 'nullable', 'integer', 'in:1,2,3,4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_code.regex' => 'Use letters, digits, spaces or dashes, e.g. IT 301.',
        ];
    }
}
