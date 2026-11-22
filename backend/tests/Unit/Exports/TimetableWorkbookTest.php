<?php

declare(strict_types=1);

use App\Enums\Weekday;
use App\Exports\Timetable\TimetableActivity;
use App\Exports\Timetable\TimetableCourseRow;
use App\Exports\Timetable\TimetableSheet;
use App\Exports\Timetable\TimetableWorkbook;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

function sectionSheet(array $extra = []): TimetableSheet
{
    return new TimetableSheet(
        'BSIT 3-F3',
        ['COLLEGE OF COMPUTING STUDIES', 'CLASS SCHEDULE: BSIT 3-F3', '1st Semester, A.Y. 2026-2027', 'Version 1'],
        [
            TimetableActivity::fromTimes(Weekday::Monday, '07:30', '09:00', 'offering-1', 'IT 301', 'Web Systems and Technologies', 'J. DELA CRUZ', 'CL 1'),
            TimetableActivity::fromTimes(Weekday::Wednesday, '07:30', '10:30', 'offering-1', 'IT 301', 'Web Systems and Technologies', 'J. DELA CRUZ', 'CL 1'),
            TimetableActivity::fromTimes(Weekday::Friday, '13:00', '14:30', 'offering-2', '=HYPERLINK("http://x")', 'Ethics', 'A. GARCIA', 'RM 105'),
            ...$extra,
        ],
        [
            new TimetableCourseRow('IT 301', 'Web Systems and Technologies', 3.0, 'J. DELA CRUZ'),
            new TimetableCourseRow('GE 105', 'Ethics', 1.5, 'A. GARCIA'),
        ],
    );
}

function roundTrip(TimetableWorkbook $workbook): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'timetable').'.xlsx';
    $workbook->save($path);
    $workbook->close();
    $loaded = IOFactory::load($path);
    unlink($path);

    return $loaded;
}

it('renders the reference header, time column and merged activity blocks', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $sheet = roundTrip($workbook)->getSheetByName('BSIT 3-F3');

    // 4 heading lines, one blank row, then the grid header on row 6.
    expect($sheet->getCell('A1')->getValue())->toBe('COLLEGE OF COMPUTING STUDIES')
        ->and(array_map(fn (string $c): mixed => $sheet->getCell($c.'6')->getValue(), ['A', 'B', 'C', 'J', 'K']))
        ->toBe(['TIME', 'MONDAY', 'ROOM', 'FRIDAY', 'ROOM'])
        ->and($sheet->getStyle('B6')->getFill()->getStartColor()->getARGB())->toBe(TimetableWorkbook::HEADER_FILL)
        ->and($sheet->getStyle('B6')->getFont()->getBold())->toBeTrue()
        ->and($sheet->getCell('A7')->getValue())->toBe('7:30-8:00')
        ->and($sheet->getCell('A27')->getValue())->toBe('5:30-6:00');

    $merges = array_keys($sheet->getMergeCells());
    expect($merges)->toContain('B7:B9', 'C7:C9', 'F7:F12', 'G7:G12', 'J18:J20', 'K18:K20')
        ->and($sheet->getCell('B7')->getValue())->toBe("IT 301\nWeb Systems and Technologies\nJ. DELA CRUZ")
        ->and($sheet->getCell('C7')->getValue())->toBe('CL 1')
        ->and($sheet->getStyle('B7')->getAlignment()->getWrapText())->toBeTrue();
});

it('keeps one colour per activity key and distinct colours for others', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $workbook->addTimetable(new TimetableSheet('Faculty', [], [
        TimetableActivity::fromTimes(Weekday::Tuesday, '10:00', '11:00', 'offering-1', 'IT 301'),
    ]));
    $loaded = roundTrip($workbook);
    $fill = fn (string $sheet, string $cell): string => $loaded->getSheetByName($sheet)->getStyle($cell)->getFill()->getStartColor()->getARGB();

    expect($fill('BSIT 3-F3', 'B7'))->toBe($fill('BSIT 3-F3', 'F7'))
        ->and($fill('BSIT 3-F3', 'B7'))->toBe($fill('Faculty', 'D7'))
        ->and($fill('BSIT 3-F3', 'B7'))->not->toBe($fill('BSIT 3-F3', 'J18'));
});

it('writes the course summary with each offering once and a total row', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $sheet = roundTrip($workbook)->getSheetByName('BSIT 3-F3');

    // Grid ends on row 27; summary header two rows below.
    expect([$sheet->getCell('A29')->getValue(), $sheet->getCell('C29')->getValue(), $sheet->getCell('H29')->getValue(), $sheet->getCell('I29')->getValue()])
        ->toBe(['COURSE CODE', 'DESCRIPTION', 'UNITS', 'INSTRUCTOR'])
        ->and($sheet->getCell('A30')->getValue())->toBe('IT 301')
        ->and($sheet->getCell('H31')->getValue())->toEqual(1.5)
        ->and($sheet->getCell('A32')->getValue())->toBe('TOTAL')
        ->and($sheet->getCell('H32')->getValue())->toEqual(4.5)
        ->and(array_keys($sheet->getMergeCells()))->toContain('A30:B30', 'C30:G30', 'I30:K30', 'A32:G32');
});

it('writes user text as text so it can never run as a formula', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $cell = roundTrip($workbook)->getSheetByName('BSIT 3-F3')->getCell('J18');

    expect($cell->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($cell->getValue())->toStartWith('=HYPERLINK');
});

it('sets landscape single-page printing over the used area', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $setup = roundTrip($workbook)->getSheetByName('BSIT 3-F3')->getPageSetup();

    expect($setup->getOrientation())->toBe(PageSetup::ORIENTATION_LANDSCAPE)
        ->and($setup->getFitToWidth())->toBe(1)
        ->and($setup->getFitToHeight())->toBe(1)
        ->and($setup->getPrintArea())->toBe('A1:K32');
});

it('extends the grid for a Saturday evening activity', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet([
        TimetableActivity::fromTimes(Weekday::Saturday, '18:00', '19:00', 'offering-3', 'IT 399'),
    ]));
    $sheet = roundTrip($workbook)->getSheetByName('BSIT 3-F3');

    expect($sheet->getCell('L6')->getValue())->toBe('SATURDAY')
        ->and($sheet->getCell('M6')->getValue())->toBe('ROOM')
        ->and($sheet->getCell('A29')->getValue())->toBe('6:30-7:00')
        ->and(array_keys($sheet->getMergeCells()))->toContain('L28:L29');
});

it('keeps warnings on a separate table sheet', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $workbook->addTable('Workload warnings', 'Workload warnings', ['FACULTY', 'EXCESS'], [['DELA CRUZ, JUAN', 3]]);
    $loaded = roundTrip($workbook);
    $warnings = $loaded->getSheetByName('Workload warnings');

    expect($loaded->getSheetNames())->toBe(['BSIT 3-F3', 'Workload warnings'])
        ->and($warnings->getCell('A3')->getValue())->toBe('FACULTY')
        ->and($warnings->getCell('A4')->getValue())->toBe('DELA CRUZ, JUAN')
        ->and($warnings->getCell('B4')->getValue())->toEqual(3);
});

it('keeps every room cell merged over exactly the rows of its activity block', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet([
        TimetableActivity::fromTimes(Weekday::Tuesday, '08:00', '11:00', 'offering-4', 'IT 303', 'Systems', 'R. REYES', 'CL 3'),
        TimetableActivity::fromTimes(Weekday::Thursday, '13:00', '13:30', 'offering-5', 'IT 304', 'Methods', 'R. REYES', 'RM 1'),
    ]));
    $sheet = roundTrip($workbook)->getSheetByName('BSIT 3-F3');

    $dayBlocks = [];
    foreach (array_keys($sheet->getMergeCells()) as $range) {
        [$from, $to] = explode(':', $range);
        preg_match('/^([A-Z]+)(\d+)$/', $from, $start);
        preg_match('/^([A-Z]+)(\d+)$/', $to, $end);
        // Grid blocks sit between the header (row 6) and the summary (row 29+), in day columns B, D, F, H, J.
        if ($start[1] === $end[1] && (int) $start[2] > 6 && (int) $end[2] < 28 && in_array($start[1], ['B', 'D', 'F', 'H', 'J'], true)) {
            $dayBlocks[] = [$start[1], (int) $start[2], (int) $end[2]];
        }
    }

    expect($dayBlocks)->not->toBeEmpty();
    foreach ($dayBlocks as [$column, $top, $bottom]) {
        $room = chr(ord($column) + 1);
        expect(array_keys($sheet->getMergeCells()))->toContain("{$room}{$top}:{$room}{$bottom}");
    }
    // A single-slot block is not merged, but still fills its own day and room cells.
    expect($sheet->getCell('H18')->getValue())->toBe('IT 304 · R. REYES')
        ->and($sheet->getCell('I18')->getValue())->toBe('RM 1');
});

it('shortens a long title in a short block instead of clipping it, and keeps it whole in the summary', function (): void {
    $title = 'Special Topics in Information Technology: Emerging Platforms, Cloud Native Architecture and Practice';
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(new TimetableSheet('Long', [], [
        TimetableActivity::fromTimes(Weekday::Monday, '07:30', '08:00', 'long', 'IT 499', $title, 'J. DELA CRUZ', 'CL 1'),
        TimetableActivity::fromTimes(Weekday::Tuesday, '07:30', '10:30', 'long', 'IT 499', $title, 'J. DELA CRUZ', 'CL 1'),
    ], [new TimetableCourseRow('IT 499', $title, 3.0, 'J. DELA CRUZ')]));
    $sheet = roundTrip($workbook)->getSheetByName('Long');

    // No headings: the grid header is row 1, slots start on row 2, the summary header is row 24.
    expect($sheet->getCell('B2')->getValue())->toBe('IT 499 · J. DELA CRUZ')
        ->and($sheet->getCell('D2')->getValue())->toBe("IT 499\n{$title}\nJ. DELA CRUZ")
        ->and($sheet->getCell('C25')->getValue())->toBe($title)
        ->and($sheet->getStyle('C25')->getAlignment()->getWrapText())->toBeTrue();
});

it('survives control characters and keeps an added weekend day on one printed page width', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(new TimetableSheet('Week', ['Bell'.chr(7).' schedule'], [
        TimetableActivity::fromTimes(Weekday::Sunday, '07:30', '09:00', 'a', "IT\t301", "Line\x01break"),
    ]));
    $sheet = roundTrip($workbook)->getSheetByName('Week');

    expect($sheet->getCell('L3')->getValue())->toBe('SUNDAY')
        ->and($sheet->getCell('A1')->getValue())->toContain('schedule')
        ->and($sheet->getPageSetup()->getFitToWidth())->toBe(1)
        ->and($sheet->getPageSetup()->getPrintArea())->toStartWith('A1:M');
});

it('writes a valid package with no formulas anywhere', function (): void {
    $workbook = new TimetableWorkbook;
    $workbook->addTimetable(sectionSheet());
    $workbook->addTable('History', 'Reserved name', ['A'], [['=1+1'], ['+SUM(A1)'], ['@cmd']]);
    $path = tempnam(sys_get_temp_dir(), 'package').'.xlsx';
    $workbook->save($path);

    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue()
        ->and($zip->locateName('[Content_Types].xml'))->not->toBeFalse()
        ->and($zip->getFromName('xl/workbook.xml'))->toContain('name="History (2)"');
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (str_starts_with($name, 'xl/worksheets/sheet')) {
            expect($zip->getFromName($name))->not->toContain('<f>')->not->toContain('<f ');
        }
    }
    $zip->close();
    unlink($path);
});
