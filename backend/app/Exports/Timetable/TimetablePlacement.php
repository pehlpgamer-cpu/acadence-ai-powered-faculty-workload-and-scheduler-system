<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

use App\Enums\Weekday;

/** A merged block on the grid. Holds more than one activity only when their slots overlap. */
final readonly class TimetablePlacement
{
    /** @param  list<TimetableActivity>  $activities */
    public function __construct(
        public Weekday $day,
        public int $firstSlot,
        public int $lastSlot,
        public array $activities,
    ) {}

    public function span(): int
    {
        return $this->lastSlot - $this->firstSlot + 1;
    }
}
