<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use App\Models\AcademicTerm;
use Illuminate\Validation\Validator;

/**
 * Cross-field checks shared by store / PATCH / PUT. PATCH may send only some
 * fields, so missing values fall back to the stored term.
 */
trait ValidatesAcademicTermConsistency
{
    /**
     * Shared field rules. $presence is "required" or "sometimes|required".
     *
     * @return array<string, array<mixed>>
     */
    protected function termRules(array $presence): array
    {
        return [
            'academic_year' => [...$presence, 'bail', 'string', 'regex:/^\d{4}-\d{4}$/', $this->consecutiveYears(...)],
            'semester' => [...$presence, 'integer', 'in:1,2,3'],
            'start_date' => [...$presence, 'date_format:Y-m-d'],
            'end_date' => [...$presence, 'date_format:Y-m-d'],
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

                $term = $this->route('academic_term');
                $term = $term instanceof AcademicTerm ? $term : null;

                $start = $this->input('start_date', $term?->start_date?->format('Y-m-d'));
                $end = $this->input('end_date', $term?->end_date?->format('Y-m-d'));

                if ($start !== null && $end !== null && $end <= $start) {
                    $validator->errors()->add('end_date', 'The end date must be after the start date.');
                }

                $duplicate = AcademicTerm::query()
                    ->where('academic_year', $this->input('academic_year', $term?->academic_year))
                    ->where('semester', (int) $this->input('semester', $term?->semester))
                    ->when($term, fn ($query) => $query->whereKeyNot($term->getKey()))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('semester', 'This semester already exists for that academic year.');
                }
            },
        ];
    }

    private function consecutiveYears(string $attribute, mixed $value, \Closure $fail): void
    {
        [$first, $second] = array_map('intval', explode('-', (string) $value));

        if ($second !== $first + 1) {
            $fail('The academic year must span two consecutive years, e.g. 2026-2027.');
        }
    }
}
