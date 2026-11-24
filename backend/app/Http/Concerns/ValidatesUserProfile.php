<?php

declare(strict_types=1);

namespace App\Http\Concerns;

trait ValidatesUserProfile
{
    protected function userProfileRules(bool $administrative = false): array
    {
        return [
            'first_name' => ['required_with:last_name', 'nullable', 'string', 'max:32'],
            'middle_name' => ['nullable', 'string', 'max:32'],
            'last_name' => ['required_with:first_name', 'nullable', 'string', 'max:32'],
            'major' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            ...($administrative ? [
                'gender_id' => ['nullable', 'uuid', 'exists:genders,id'],
                'workload_hours' => ['sometimes', 'integer', 'between:0,2147483647'],
                'overload_priority' => ['sometimes', 'integer', 'between:0,2147483647'],
                'approved_at' => ['nullable', 'date'],
            ] : []),
        ];
    }
}
