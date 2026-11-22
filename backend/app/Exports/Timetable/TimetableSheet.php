<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

/** Everything one timetable sheet shows; exports build these, the workbook renders them. */
final readonly class TimetableSheet
{
    /**
     * @param  list<string>  $headings  Title lines above the grid (institution, owner, term, version).
     * @param  list<TimetableActivity>  $activities
     * @param  list<TimetableCourseRow>  $courses
     */
    public function __construct(
        public string $name,
        public array $headings,
        public array $activities,
        public array $courses = [],
        public string $detailHeading = 'INSTRUCTOR',
    ) {}

    public function totalUnits(): float
    {
        return array_sum(array_map(fn (TimetableCourseRow $row): float => $row->units, $this->courses));
    }
}
