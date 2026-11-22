<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\IOFactory;

it('writes the sample timetable workbook', function (): void {
    $path = sys_get_temp_dir().'/acadence-timetable-sample.xlsx';

    $this->artisan('timetable:sample', ['path' => $path])->assertSuccessful();

    expect(IOFactory::load($path)->getSheetNames())->toBe(['BSIT 3-F3', 'DELA CRUZ, J.', 'Workload warnings']);
    unlink($path);
});
