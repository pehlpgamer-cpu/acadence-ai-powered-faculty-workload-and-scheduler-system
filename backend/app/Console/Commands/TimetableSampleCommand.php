<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Weekday;
use App\Exports\Timetable\TimetableActivity;
use App\Exports\Timetable\TimetableCourseRow;
use App\Exports\Timetable\TimetableSheet;
use App\Exports\Timetable\TimetableWorkbook;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Writes a populated reference case so the template can be compared with the supplied timetable image. */
#[Signature('timetable:sample {path? : Where to write the .xlsx file}')]
#[Description('Write a sample timetable workbook in the export template layout')]
final class TimetableSampleCommand extends Command
{
    private const array COURSES = [
        ['key' => 'it301', 'code' => 'IT 301', 'title' => 'Web Systems and Technologies', 'units' => 3.0, 'faculty' => 'J. DELA CRUZ'],
        ['key' => 'it302', 'code' => 'IT 302', 'title' => 'Information Assurance and Security 1', 'units' => 3.0, 'faculty' => 'M. SANTOS'],
        ['key' => 'it303', 'code' => 'IT 303', 'title' => 'Systems Integration and Architecture 1', 'units' => 3.0, 'faculty' => 'J. DELA CRUZ'],
        ['key' => 'it304', 'code' => 'IT 304', 'title' => 'Quantitative Methods', 'units' => 3.0, 'faculty' => 'R. REYES'],
        ['key' => 'ge105', 'code' => 'GE 105', 'title' => 'Ethics', 'units' => 3.0, 'faculty' => 'A. GARCIA'],
        ['key' => 'pe3', 'code' => 'PATHFIT 3', 'title' => 'Physical Activity Towards Health and Fitness 3', 'units' => 2.0, 'faculty' => 'L. MENDOZA'],
    ];

    /** [course key, day, start, end, room] */
    private const array SESSIONS = [
        ['it301', Weekday::Monday, '07:30', '09:00', 'CL 1'], ['it301', Weekday::Wednesday, '07:30', '10:30', 'CL 1'],
        ['it302', Weekday::Monday, '09:00', '10:30', 'RM 204'], ['it302', Weekday::Thursday, '13:00', '16:00', 'CL 2'],
        ['it303', Weekday::Tuesday, '08:00', '11:00', 'CL 3'], ['it303', Weekday::Friday, '08:00', '09:30', 'RM 204'],
        ['it304', Weekday::Tuesday, '13:00', '14:30', 'RM 301'], ['it304', Weekday::Thursday, '08:00', '09:30', 'RM 301'],
        ['ge105', Weekday::Wednesday, '13:00', '14:30', 'RM 105'], ['ge105', Weekday::Friday, '13:00', '14:30', 'RM 105'],
        ['pe3', Weekday::Friday, '15:00', '17:00', 'GYM'],
    ];

    public function handle(): int
    {
        $path = $this->argument('path') ?? storage_path('app/private/timetable-sample.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $courses = array_column(self::COURSES, null, 'key');
        $workbook = new TimetableWorkbook;
        $headings = ['COLLEGE OF COMPUTING STUDIES', '1st Semester, A.Y. 2026-2027', 'Schedule version 1 (draft)'];

        $sectionActivities = array_map(fn (array $s): TimetableActivity => TimetableActivity::fromTimes(
            $s[1], $s[2], $s[3], $s[0], $courses[$s[0]]['code'], $courses[$s[0]]['title'], $courses[$s[0]]['faculty'], $s[4],
        ), self::SESSIONS);
        $workbook->addTimetable(new TimetableSheet(
            'BSIT 3-F3',
            [$headings[0], 'CLASS SCHEDULE: BSIT 3-F3', $headings[1], $headings[2]],
            $sectionActivities,
            array_map(fn (array $c): TimetableCourseRow => new TimetableCourseRow($c['code'], $c['title'], $c['units'], $c['faculty']), self::COURSES),
        ));

        $faculty = array_values(array_filter($sectionActivities, fn (TimetableActivity $a): bool => $a->detail === 'J. DELA CRUZ'));
        $facultyActivities = [
            ...array_map(fn (TimetableActivity $a): TimetableActivity => new TimetableActivity(
                $a->day, $a->startMinute, $a->endMinute, $a->key, $a->code, $a->title, 'BSIT 3-F3', $a->room,
            ), $faculty),
            TimetableActivity::fromTimes(Weekday::Thursday, '14:00', '17:00', 'research:1', 'RESEARCH', 'Capstone Advising', 'Research block'),
        ];
        $workbook->addTimetable(new TimetableSheet(
            'DELA CRUZ, J.',
            [$headings[0], 'FACULTY SCHEDULE: DELA CRUZ, JUAN', $headings[1], $headings[2]],
            $facultyActivities,
            [
                new TimetableCourseRow('IT 301', 'Web Systems and Technologies', 3.0, 'BSIT 3-F3'),
                new TimetableCourseRow('IT 303', 'Systems Integration and Architecture 1', 3.0, 'BSIT 3-F3'),
            ],
            'SECTION',
        ));

        $workbook->addTable('Workload warnings', 'Workload warnings (do not block publication)', ['FACULTY', 'DESIGNATION', 'AREA', 'ACTUAL', 'LIMIT', 'EXCESS', 'MESSAGE'], [
            ['DELA CRUZ, JUAN', 'Instructor I', 'Research', 6, 3, 3, 'Research workload exceeds the designation limit by 3.'],
        ]);

        $workbook->save($path);
        $workbook->close();
        $this->components->info("Sample timetable written to {$path}");

        return self::SUCCESS;
    }
}
