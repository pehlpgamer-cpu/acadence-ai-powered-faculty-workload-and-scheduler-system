<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

use App\Enums\Weekday;
use InvalidArgumentException;

/**
 * One timed block on a timetable sheet: a teaching session or a scheduled research block.
 * `key` groups blocks that must share a colour across every sheet (an offering, a research activity).
 */
final readonly class TimetableActivity
{
    public function __construct(
        public Weekday $day,
        public int $startMinute,
        public int $endMinute,
        public string $key,
        public string $code,
        public string $title = '',
        public string $detail = '',
        public string $room = '',
    ) {
        if ($startMinute < 0 || $endMinute > 24 * 60 || $endMinute <= $startMinute) {
            throw new InvalidArgumentException("Activity {$code} must end after it starts within one day.");
        }
    }

    /** Minutes since midnight for "HH:MM" or "HH:MM:SS". */
    public static function minutes(string $time): int
    {
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $time, $parts) !== 1) {
            throw new InvalidArgumentException("Invalid time {$time}.");
        }

        return (int) $parts[1] * 60 + (int) $parts[2];
    }

    public static function fromTimes(Weekday $day, string $start, string $end, string $key, string $code, string $title = '', string $detail = '', string $room = ''): self
    {
        return new self($day, self::minutes($start), self::minutes($end), $key, $code, $title, $detail, $room);
    }
}
