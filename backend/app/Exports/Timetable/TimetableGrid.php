<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

use App\Enums\Weekday;

/**
 * Pure layout: which days and time slots a sheet shows and where each block sits.
 * Defaults to the reference Monday-Friday, 7:30-18:00, 30-minute layout and widens
 * only when real activities fall outside it.
 */
final class TimetableGrid
{
    public const int DEFAULT_START = 7 * 60 + 30;

    public const int DEFAULT_END = 18 * 60;

    public const int SLOT_MINUTES = 30;

    /** @var list<Weekday> */
    public readonly array $days;

    public readonly int $start;

    public readonly int $end;

    /** @var list<TimetablePlacement> */
    public readonly array $placements;

    /** @param  list<TimetableActivity>  $activities */
    public function __construct(array $activities, public readonly int $slotMinutes = self::SLOT_MINUTES)
    {
        $days = Weekday::workweek();
        $start = self::DEFAULT_START;
        $end = self::DEFAULT_END;

        foreach ($activities as $activity) {
            if (! in_array($activity->day, $days, true)) {
                $days[] = $activity->day;
            }
            $start = min($start, intdiv($activity->startMinute, $slotMinutes) * $slotMinutes);
            $end = max($end, (int) ceil($activity->endMinute / $slotMinutes) * $slotMinutes);
        }

        usort($days, fn (Weekday $a, Weekday $b): int => $a->position() <=> $b->position());
        $this->days = $days;
        $this->start = $start;
        $this->end = $end;
        $this->placements = $this->place($activities);
    }

    public function slotCount(): int
    {
        return intdiv($this->end - $this->start, $this->slotMinutes);
    }

    public function slotLabel(int $slot): string
    {
        $from = $this->start + $slot * $this->slotMinutes;

        return self::clock($from).'-'.self::clock($from + $this->slotMinutes);
    }

    public function dayIndex(Weekday $day): int
    {
        return (int) array_search($day, $this->days, true);
    }

    /** 12-hour clock without a suffix, as printed timetables use: 7:30, 12:00, 1:30. */
    public static function clock(int $minutes): string
    {
        $hour = intdiv($minutes, 60) % 12;

        return sprintf('%d:%02d', $hour === 0 ? 12 : $hour, $minutes % 60);
    }

    /**
     * @param  list<TimetableActivity>  $activities
     * @return list<TimetablePlacement>
     */
    private function place(array $activities): array
    {
        usort($activities, fn (TimetableActivity $a, TimetableActivity $b): int => [$a->day->position(), $a->startMinute, $a->endMinute, $a->code]
            <=> [$b->day->position(), $b->startMinute, $b->endMinute, $b->code]);

        $placements = [];
        $open = null;

        foreach ($activities as $activity) {
            $first = intdiv($activity->startMinute - $this->start, $this->slotMinutes);
            $last = (int) ceil(($activity->endMinute - $this->start) / $this->slotMinutes) - 1;

            if ($open !== null && $open['day'] === $activity->day && $first <= $open['last']) {
                $open['last'] = max($open['last'], $last);
                $open['activities'][] = $activity;

                continue;
            }

            if ($open !== null) {
                $placements[] = new TimetablePlacement($open['day'], $open['first'], $open['last'], $open['activities']);
            }
            $open = ['day' => $activity->day, 'first' => $first, 'last' => $last, 'activities' => [$activity]];
        }

        if ($open !== null) {
            $placements[] = new TimetablePlacement($open['day'], $open['first'], $open['last'], $open['activities']);
        }

        return $placements;
    }
}
