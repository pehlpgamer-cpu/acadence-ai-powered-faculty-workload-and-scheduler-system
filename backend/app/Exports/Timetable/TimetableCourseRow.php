<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

/** One line of the course summary table under a timetable. Callers pass each offering once. */
final readonly class TimetableCourseRow
{
    public function __construct(
        public string $code,
        public string $description,
        public float $units,
        public string $detail = '',
    ) {}
}
