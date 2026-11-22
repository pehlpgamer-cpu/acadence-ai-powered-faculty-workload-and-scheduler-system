<?php

declare(strict_types=1);

use App\Enums\Weekday;
use App\Exports\Timetable\SheetNames;
use App\Exports\Timetable\TimetableActivity;
use App\Exports\Timetable\TimetableGrid;

function activity(Weekday $day, string $start, string $end, string $code = 'IT 301'): TimetableActivity
{
    return TimetableActivity::fromTimes($day, $start, $end, strtolower($code), $code);
}

it('defaults to the reference Monday-Friday, 7:30-18:00, 30-minute layout', function (): void {
    $grid = new TimetableGrid([]);

    expect(array_map(fn (Weekday $d): string => $d->label(), $grid->days))->toBe(['MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY'])
        ->and($grid->slotCount())->toBe(21)
        ->and($grid->slotLabel(0))->toBe('7:30-8:00')
        ->and($grid->slotLabel(9))->toBe('12:00-12:30')
        ->and($grid->slotLabel(20))->toBe('5:30-6:00');
});

it('widens days and hours only for activities outside the default', function (): void {
    $grid = new TimetableGrid([
        activity(Weekday::Saturday, '06:45', '08:00'),
        activity(Weekday::Wednesday, '18:00', '19:15', 'IT 302'),
    ]);

    expect($grid->days[array_key_last($grid->days)])->toBe(Weekday::Saturday)
        ->and($grid->start)->toBe(6 * 60 + 30)
        ->and($grid->end)->toBe(19 * 60 + 30);
});

it('places blocks on slot rows and keeps back-to-back sessions apart', function (): void {
    $grid = new TimetableGrid([
        activity(Weekday::Monday, '09:00', '10:30', 'IT 302'),
        activity(Weekday::Monday, '07:30', '09:00'),
    ]);

    expect($grid->placements)->toHaveCount(2)
        ->and([$grid->placements[0]->firstSlot, $grid->placements[0]->lastSlot])->toBe([0, 2])
        ->and([$grid->placements[1]->firstSlot, $grid->placements[1]->lastSlot])->toBe([3, 5]);
});

it('combines overlapping activities into one block instead of overwriting either', function (): void {
    $grid = new TimetableGrid([
        activity(Weekday::Tuesday, '08:00', '10:00'),
        activity(Weekday::Tuesday, '09:00', '11:00', 'IT 302'),
    ]);

    expect($grid->placements)->toHaveCount(1)
        ->and($grid->placements[0]->span())->toBe(6)
        ->and($grid->placements[0]->activities)->toHaveCount(2);
});

it('rejects activities that do not end after they start', function (): void {
    activity(Weekday::Monday, '10:00', '10:00');
})->throws(InvalidArgumentException::class);

it('makes valid unique sheet names', function (): void {
    $names = new SheetNames;

    expect($names->claim('BSIT 3-F3'))->toBe('BSIT 3-F3')
        ->and($names->claim('bsit 3-f3'))->toBe('bsit 3-f3 (2)')
        ->and($names->claim('a/b:c*?[x]'))->toBe('a b c x')
        ->and(mb_strlen($names->claim(str_repeat('Z', 40))))->toBe(31)
        ->and($names->claim(str_repeat('z', 40)))->toEndWith(' (2)')
        ->and($names->claim("''"))->toBe('Sheet');
});

it('never uses a sheet name Excel reserves', function (): void {
    $names = new SheetNames;

    expect($names->claim('History'))->toBe('History (2)')
        ->and($names->claim('history'))->toBe('history (3)');
});
