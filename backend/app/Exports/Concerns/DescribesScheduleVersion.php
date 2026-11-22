<?php

declare(strict_types=1);

namespace App\Exports\Concerns;

use App\Models\AcademicTerm;
use Illuminate\Support\Str;

/** Shared wording so every export names its term and schedule version the same way. */
trait DescribesScheduleVersion
{
    private function caption(AcademicTerm $term, object $version): string
    {
        return $term->displayName()." · Schedule version {$version->version} ({$version->status})";
    }

    private function versionFilename(string $subject, AcademicTerm $term, object $version): string
    {
        return Str::slug("{$subject} {$term->academic_year} semester {$term->semester} v{$version->version}").'.xlsx';
    }
}
