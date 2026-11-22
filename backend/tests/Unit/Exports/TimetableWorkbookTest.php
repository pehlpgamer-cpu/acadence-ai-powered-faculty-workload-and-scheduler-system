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
