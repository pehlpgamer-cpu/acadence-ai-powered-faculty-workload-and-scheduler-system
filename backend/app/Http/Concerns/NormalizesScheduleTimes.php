<?php

declare(strict_types=1);

namespace App\Http\Concerns;

/**
 * Accepts "HH:MM" or "HH:MM:SS" and stores "HH:MM:SS", so SQLite and
 * PostgreSQL hold the same value for time_start / time_end.
 */
trait NormalizesScheduleTimes
{
    protected function prepareForValidation(): void
    {
        foreach (['time_start', 'time_end'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
                $this->merge([$field => $value.':00']);
            }
        }
    }
}
