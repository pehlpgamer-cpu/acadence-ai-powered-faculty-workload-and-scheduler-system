<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

/** Hands out light, print-friendly fills so one activity key keeps one colour in every sheet of a workbook. */
final class ActivityPalette
{
    private const array FILLS = [
        'FFDDEBF7', 'FFFCE4D6', 'FFE2EFDA', 'FFFFF2CC', 'FFEDE2F6',
        'FFD9F2F2', 'FFF8D7DA', 'FFE7E6E6', 'FFFFE5B4', 'FFDCE6F0',
    ];

    /** @var array<string, string> */
    private array $assigned = [];

    public function fill(string $key): string
    {
        return $this->assigned[$key] ??= self::FILLS[count($this->assigned) % count(self::FILLS)];
    }
}
