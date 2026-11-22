<?php

declare(strict_types=1);

namespace App\Exports\Timetable;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Reusable timetable workbook in the reference layout: title lines, a dark-blue weekday header with
 * TIME and a ROOM column beside each day, merged activity blocks, then the course summary and TOTAL row.
 * Warnings and workload summaries go on separate table sheets so the timetable itself stays faithful.
 * Every user-provided value is written as an explicit string, so "=..." never becomes a formula.
 */
final class TimetableWorkbook
{
    public const string HEADER_FILL = 'FF1F3864';

    public const string HEADER_FONT = 'FFFFFFFF';

    private const float TIME_WIDTH = 13.0;

    private const float DAY_WIDTH = 22.0;

    private const float ROOM_WIDTH = 10.0;

    private const float SLOT_HEIGHT = 21.0;

    private const int LINE_CHARS = 26;

    private readonly Spreadsheet $spreadsheet;

    private readonly ActivityPalette $palette;

    private readonly SheetNames $names;

    private bool $empty = true;

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet;
        $this->palette = new ActivityPalette;
        $this->names = new SheetNames;
        $this->spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);
    }

    public function spreadsheet(): Spreadsheet
    {
        return $this->spreadsheet;
    }

    public function addTimetable(TimetableSheet $data): Worksheet
    {
        $sheet = $this->newSheet($data->name);
        $grid = new TimetableGrid($data->activities);
        $lastColumn = 1 + 2 * count($grid->days);

        $row = $this->writeHeadings($sheet, $data->headings, $lastColumn);
        $headerRow = $row;
        $this->writeGridHeader($sheet, $grid, $headerRow);
        $this->writeTimeColumn($sheet, $grid, $headerRow + 1);
        foreach ($grid->placements as $placement) {
            $this->writePlacement($sheet, $grid, $placement, $headerRow + 1);
        }
        $gridEnd = $headerRow + $grid->slotCount();
        $this->box($sheet, [1, $headerRow, $lastColumn, $gridEnd], Border::BORDER_MEDIUM);

        $end = $this->writeCourseSummary($sheet, $data, $gridEnd + 2, $lastColumn);

        $sheet->getColumnDimension('A')->setWidth(self::TIME_WIDTH);
        foreach (array_keys($grid->days) as $index) {
            $sheet->getColumnDimensionByColumn(2 + 2 * $index)->setWidth(self::DAY_WIDTH);
            $sheet->getColumnDimensionByColumn(3 + 2 * $index)->setWidth(self::ROOM_WIDTH);
        }
        $this->preparePrint($sheet, 'A1:'.$this->cell($lastColumn, $end));

        return $sheet;
    }

    /**
     * A plain bordered table sheet with a dark-blue header (warnings, workload summaries, indexes).
     *
     * With $filter the header gets AutoFilter dropdowns and stays frozen while scrolling.
     *
     * @param  list<string>  $headings
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function addTable(string $name, string $title, array $headings, array $rows, bool $filter = false): Worksheet
    {
        $sheet = $this->newSheet($name);
        $columns = max(1, count($headings));

        $this->text($sheet, 1, 1, $title);
        $sheet->mergeCells($this->range(1, 1, $columns, 1));
        $sheet->getStyle($this->range(1, 1, $columns, 1))->getFont()->setBold(true)->setSize(12);

        foreach ($headings as $index => $heading) {
            $this->text($sheet, $index + 1, 3, $heading);
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth(max(12, min(50, mb_strlen($heading) + 6)));
        }
        $this->headerStyle($sheet, [1, 3, $columns, 3]);

        foreach ($rows as $offset => $values) {
            foreach (array_values($values) as $index => $value) {
                $this->value($sheet, $index + 1, 4 + $offset, $value);
            }
        }
        $end = 3 + max(count($rows), 0);
        $sheet->getStyle($this->range(1, 4, $columns, max(4, $end)))->getAlignment()
            ->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        $this->grid($sheet, [1, 3, $columns, $end]);
        if ($filter && $rows !== []) {
            $sheet->setAutoFilter($this->range(1, 3, $columns, $end));
            $sheet->freezePane('A4');
        }
        $this->preparePrint($sheet, 'A1:'.$this->cell($columns, $end));

        return $sheet;
    }

    /**
     * A first sheet that names the workbook's scope and links to every other sheet.
     *
     * @param  list<string>  $titleLines  Scope lines: what, term, version and state, export time.
     * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $rows  [type, name, details, target sheet title]
     */
    public function addIndex(string $name, array $titleLines, array $rows): Worksheet
    {
        $sheet = $this->newSheet($name, position: 0);
        foreach ($titleLines as $index => $line) {
            $this->text($sheet, 1, $index + 1, $line);
            $sheet->getStyle($this->cell(1, $index + 1))->getFont()->setBold($index === 0)->setSize($index === 0 ? 12 : 10);
        }

        $header = count($titleLines) + 2;
        foreach (['TYPE', 'NAME', 'DETAILS', 'SHEET'] as $index => $heading) {
            $this->text($sheet, $index + 1, $header, $heading);
        }
        $this->headerStyle($sheet, [1, $header, 4, $header]);

        foreach ($rows as $offset => [$type, $label, $details, $target]) {
            $row = $header + 1 + $offset;
            $this->text($sheet, 1, $row, $type);
            $this->text($sheet, 2, $row, $label);
            $this->text($sheet, 3, $row, $details);
            $this->text($sheet, 4, $row, $target);
            $link = $sheet->getCell($this->cell(4, $row))->getHyperlink();
            $link->setUrl("sheet://'".str_replace("'", "''", $target)."'!A1");
            $link->setTooltip("Open {$target}");
            $sheet->getStyle($this->cell(4, $row))->getFont()->setUnderline(true)->getColor()->setARGB('FF0563C1');
        }

        $end = $header + count($rows);
        $this->grid($sheet, [1, $header, 4, $end]);
        foreach ([1 => 16, 2 => 32, 3 => 42, 4 => 32] as $column => $width) {
            $sheet->getColumnDimensionByColumn($column)->setWidth($width);
        }
        $sheet->getStyle($this->range(1, $header + 1, 4, max($header + 1, $end)))->getAlignment()->setWrapText(true);
        $this->preparePrint($sheet, 'A1:'.$this->cell(4, $end));
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setFitToHeight(0);

        return $sheet;
    }

    public function save(string $target): void
    {
        if ($this->empty) {
            $this->addTable('Timetable', 'No scheduled activities', [], []);
        }
        $this->spreadsheet->setActiveSheetIndex(0);
        (new Xlsx($this->spreadsheet))->save($target);
    }

    public function close(): void
    {
        $this->spreadsheet->disconnectWorksheets();
    }

    private function newSheet(string $name, ?int $position = null): Worksheet
    {
        $sheet = $this->empty ? $this->spreadsheet->getActiveSheet() : $this->spreadsheet->createSheet($position);
        $this->empty = false;
        $sheet->setTitle($this->names->claim($name));
        $sheet->getSheetView()->setZoomScale(90);

        return $sheet;
    }

    /** @param  list<string>  $headings */
    private function writeHeadings(Worksheet $sheet, array $headings, int $lastColumn): int
    {
        foreach ($headings as $index => $heading) {
            $row = $index + 1;
            $this->text($sheet, 1, $row, $heading);
            $sheet->mergeCells($this->range(1, $row, $lastColumn, $row));
            $style = $sheet->getStyle($this->range(1, $row, $lastColumn, $row));
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $style->getFont()->setBold(true)->setSize($index === 0 ? 12 : 10);
            $sheet->getRowDimension($row)->setRowHeight($index === 0 ? 20 : 16);
        }

        return count($headings) === 0 ? 1 : count($headings) + 2;
    }

    private function writeGridHeader(Worksheet $sheet, TimetableGrid $grid, int $row): void
    {
        $this->text($sheet, 1, $row, 'TIME');
        foreach ($grid->days as $index => $day) {
            $this->text($sheet, 2 + 2 * $index, $row, $day->label());
            $this->text($sheet, 3 + 2 * $index, $row, 'ROOM');
        }
        $this->headerStyle($sheet, [1, $row, 1 + 2 * count($grid->days), $row]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    private function writeTimeColumn(Worksheet $sheet, TimetableGrid $grid, int $firstRow): void
    {
        $lastColumn = 1 + 2 * count($grid->days);
        for ($slot = 0; $slot < $grid->slotCount(); $slot++) {
            $row = $firstRow + $slot;
            $this->text($sheet, 1, $row, $grid->slotLabel($slot));
            $sheet->getRowDimension($row)->setRowHeight(self::SLOT_HEIGHT);
        }
        $last = $firstRow + $grid->slotCount() - 1;
        $this->grid($sheet, [1, $firstRow, $lastColumn, $last]);
        $sheet->getStyle($this->range(1, $firstRow, 1, $last))->getFont()->setBold(true);
        $sheet->getStyle($this->range(1, $firstRow, $lastColumn, $last))->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }

    private function writePlacement(Worksheet $sheet, TimetableGrid $grid, TimetablePlacement $placement, int $firstRow): void
    {
        $dayColumn = 2 + 2 * $grid->dayIndex($placement->day);
        $top = $firstRow + $placement->firstSlot;
        $bottom = $firstRow + $placement->lastSlot;
        $capacity = max(1, (int) floor($placement->span() * self::SLOT_HEIGHT / 11));

        $this->text($sheet, $dayColumn, $top, $this->blockText($placement->activities, $capacity));
        $rooms = array_values(array_unique(array_filter(array_map(fn (TimetableActivity $a): string => $a->room, $placement->activities))));
        $this->text($sheet, $dayColumn + 1, $top, implode("\n", $rooms));

        foreach ([$dayColumn, $dayColumn + 1] as $column) {
            if ($bottom > $top) {
                $sheet->mergeCells($this->range($column, $top, $column, $bottom));
            }
        }

        $box = [$dayColumn, $top, $dayColumn + 1, $bottom];
        $sheet->getStyle($this->range(...$box))->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $this->palette->fill($placement->activities[0]->key)]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'font' => ['size' => 8],
        ]);
        $sheet->getStyle($this->range($dayColumn, $top, $dayColumn, $top))->getFont()->setBold(true);
        $this->box($sheet, $box, Border::BORDER_MEDIUM);
    }

    /**
     * Code, title, then detail (instructor or section). A short block drops the title before
     * anything else: the course summary under the grid still carries it in full.
     *
     * @param  list<TimetableActivity>  $activities
     */
    private function blockText(array $activities, int $capacity): string
    {
        $full = [];
        $short = [];
        foreach ($activities as $activity) {
            $full = [...$full, ...array_filter([$activity->code, $activity->title, $activity->detail])];
            $short[] = implode(' · ', array_filter([$activity->code, $activity->detail]));
        }

        $lines = array_sum(array_map(fn (string $line): int => max(1, (int) ceil(mb_strlen($line) / self::LINE_CHARS)), $full));

        return implode("\n", $lines <= $capacity ? $full : $short);
    }

    private function writeCourseSummary(Worksheet $sheet, TimetableSheet $data, int $row, int $lastColumn): int
    {
        // Spread the four columns across the timetable width: code | description | units | detail.
        $code = [1, 2];
        $units = max(4, $lastColumn - 3);
        $description = [3, $units - 1];
        $detail = [$units + 1, $lastColumn];

        $put = function (int $line, array $values, bool $total = false) use ($sheet, $code, $description, $units, $detail): void {
            $cells = $total
                ? [[[$code[0], $description[1]], $values[0]], [[$units, $units], $values[2]], [$detail, $values[3]]]
                : [[$code, $values[0]], [$description, $values[1]], [[$units, $units], $values[2]], [$detail, $values[3]]];
            foreach ($cells as [[$from, $to], $value]) {
                $this->value($sheet, $from, $line, $value);
                if ($to > $from) {
                    $sheet->mergeCells($this->range($from, $line, $to, $line));
                }
            }
            $sheet->getRowDimension($line)->setRowHeight(18);
        };

        $put($row, ['COURSE CODE', 'DESCRIPTION', 'UNITS', $data->detailHeading]);
        $this->headerStyle($sheet, [1, $row, $lastColumn, $row]);

        $line = $row;
        foreach ($data->courses as $course) {
            $put(++$line, [$course->code, $course->description, $course->units, $course->detail]);
        }
        $put(++$line, ['TOTAL', '', $data->totalUnits(), ''], total: true);
        $sheet->getStyle($this->range(1, $line, $lastColumn, $line))->getFont()->setBold(true);

        $sheet->getStyle($this->range(1, $row + 1, $lastColumn, $line))->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getStyle($this->range($description[0], $row + 1, $description[1], $line))->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        foreach ([$code, [$units, $units], $detail] as [$from, $to]) {
            $sheet->getStyle($this->range($from, $row + 1, $to, $line))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->getStyle($this->range(1, $line, $description[1], $line))->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $this->grid($sheet, [1, $row, $lastColumn, $line]);
        $this->box($sheet, [1, $row, $lastColumn, $line], Border::BORDER_MEDIUM);

        return $line;
    }

    private function preparePrint(Worksheet $sheet, string $area): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(1)
            ->setHorizontalCentered(true)
            ->setPrintArea($area);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.3)->setRight(0.3)->setHeader(0.2)->setFooter(0.2);
        $sheet->setShowGridlines(false);
    }

    /** @param  array{int, int, int, int}  $box */
    private function headerStyle(Worksheet $sheet, array $box): void
    {
        $sheet->getStyle($this->range(...$box))->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => self::HEADER_FONT], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::HEADER_FILL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]],
        ]);
    }

    /** @param  array{int, int, int, int}  $box */
    private function grid(Worksheet $sheet, array $box): void
    {
        $sheet->getStyle($this->range(...$box))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF808080');
    }

    /** @param  array{int, int, int, int}  $box */
    private function box(Worksheet $sheet, array $box, string $style): void
    {
        $sheet->getStyle($this->range(...$box))->getBorders()->getOutline()
            ->setBorderStyle($style)->getColor()->setARGB('FF000000');
    }

    private function text(Worksheet $sheet, int $column, int $row, string $text): void
    {
        $sheet->setCellValueExplicit($this->cell($column, $row), $text, DataType::TYPE_STRING);
    }

    private function value(Worksheet $sheet, int $column, int $row, string|int|float|null $value): void
    {
        if (is_int($value) || is_float($value)) {
            $sheet->setCellValueExplicit($this->cell($column, $row), $value, DataType::TYPE_NUMERIC);

            return;
        }
        $this->text($sheet, $column, $row, (string) $value);
    }

    private function cell(int $column, int $row): string
    {
        return Coordinate::stringFromColumnIndex($column).$row;
    }

    private function range(int $fromColumn, int $fromRow, int $toColumn, int $toRow): string
    {
        return $this->cell($fromColumn, $fromRow).':'.$this->cell($toColumn, $toRow);
    }
}
