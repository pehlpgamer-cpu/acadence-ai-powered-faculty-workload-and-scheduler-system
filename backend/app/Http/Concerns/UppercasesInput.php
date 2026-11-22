<?php

declare(strict_types=1);

namespace App\Http\Concerns;

/**
 * Trims and uppercases code-like fields before validation, so "bsit" and
 * "BSIT" are the same value for unique checks on every database.
 */
trait UppercasesInput
{
    /**
     * @return list<string>
     */
    abstract protected function uppercaseFields(): array;

    protected function prepareForValidation(): void
    {
        foreach ($this->uppercaseFields() as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => strtoupper(trim($value))]);
            }
        }
    }
}
