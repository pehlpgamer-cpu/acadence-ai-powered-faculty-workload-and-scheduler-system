<?php

declare(strict_types=1);

namespace App\Exports;

use App\Enums\Weekday;
use App\Exports\Concerns\DescribesScheduleVersion;
use App\Exports\Timetable\TimetableActivity;
use App\Exports\Timetable\TimetableCourseRow;
use App\Exports\Timetable\TimetableSheet;
use App\Exports\Timetable\TimetableWorkbook;
use App\Models\AcademicTerm;
use Illuminate\Support\Collection;

/**
 * Faculty-only workbook: one timetable sheet per selected faculty member (teaching sessions
 * with section and room, plus scheduled research blocks), then one workload summary sheet.
 * Reads a schedule version's contents, so it never mixes drafts with published data, and
 * never includes faculty or sections that were not selected.
 */
final class FacultyScheduleExport
{
    use DescribesScheduleVersion;

    public const array SUMMARY_HEADINGS = [
        'FACULTY', 'DESIGNATION', 'AREA', 'ACTUAL', 'LIMIT', 'EXCESS', 'UNIT', 'STATUS', 'NOTES',
    ];

    /**
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @param  list<int>  $facultyIds
     * @param  array<int, string>  $names  Current names, used for faculty absent from the version.
     */
    public function build(AcademicTerm $term, object $version, array $contents, array $facultyIds, array $names): TimetableWorkbook
    {
        $workbook = new TimetableWorkbook;
        $faculty = $this->addTimetables($workbook, $term, $version, $contents, $facultyIds, $names);
        $workbook->addTable(
            'Workload summary',
            'Faculty workload summary · '.$this->caption($term, $version),
            self::SUMMARY_HEADINGS,
            $this->summary($faculty),
        );

        return $workbook;
    }

    /**
     * One timetable sheet per faculty member, sorted by name.
     *
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @param  list<int>  $facultyIds
     * @param  array<int, string>  $names
     * @return list<array{id: int, name: string, designation: string|null, workload: array<string, mixed>|null, sheet: string}>
     */
    public function addTimetables(TimetableWorkbook $workbook, AcademicTerm $term, object $version, array $contents, array $facultyIds, array $names): array
    {
        $workloads = collect($contents['faculty_workloads'] ?? [])->keyBy('faculty_id');
        $entries = collect($contents['entries'] ?? [])->groupBy('faculty_id');
        $caption = $this->caption($term, $version);

        return collect($facultyIds)
            ->map(fn (int $id): array => [
                'id' => $id,
                'name' => (string) ($workloads->get($id)['faculty_name'] ?? $names[$id] ?? "Faculty #{$id}"),
                'workload' => $workloads->get($id),
            ])
            ->sortBy(fn (array $row): string => mb_strtolower($row['name']))
            ->map(function (array $row) use ($workbook, $entries, $caption): array {
                $designation = $row['workload']['designation']['designation_name'] ?? null;
                $own = $entries->get($row['id'], collect());
                $sheet = $workbook->addTimetable(new TimetableSheet(
                    $row['name'],
                    ['FACULTY SCHEDULE', mb_strtoupper($row['name']), 'Designation: '.($designation ?? 'not assigned for this term'), $caption],
                    [...$this->sessions($own), ...$this->researchBlocks($row['workload'])],
                    $this->courses($own),
                    'SECTION',
                ));

                return [...$row, 'designation' => $designation, 'sheet' => $sheet->getTitle()];
            })
            ->values()->all();
    }

    /**
     * Teaching and research rows for every faculty member addTimetables() returned.
     *
     * @param  list<array{name: string, designation: string|null, workload: array<string, mixed>|null}>  $faculty
     * @return list<list<string|float|null>>
     */
    public function summary(array $faculty): array
    {
        return array_merge([], ...array_map(
            fn (array $row): array => $this->summaryRows($row['name'], $row['designation'], $row['workload']),
            $faculty,
        ));
    }

    public function filename(AcademicTerm $term, object $version): string
    {
        return $this->versionFilename('faculty timetables', $term, $version);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $entries
     * @return list<TimetableActivity>
     */
    private function sessions(Collection $entries): array
    {
        return $entries->map(function (array $entry): TimetableActivity {
            $offering = $entry['course_offering'] ?? null;
            $day = Weekday::from($entry['day']);
            $start = TimetableActivity::minutes($entry['time_start']);
            $end = TimetableActivity::minutes($entry['time_end']);
            $room = (string) ($entry['room']['name'] ?? '');

            if ($offering !== null) {
                return new TimetableActivity(
                    $day, $start, $end, 'offering:'.$offering['id'],
                    (string) ($offering['course']['course_code'] ?? 'COURSE'),
                    (string) ($offering['course']['course_description'] ?? ''),
                    (string) ($offering['college_section']['label'] ?? ''),
                    $room,
                );
            }

            $type = (string) ($entry['workload_type']['type'] ?? 'Workload');

            return new TimetableActivity($day, $start, $end, 'workload:'.mb_strtolower($type), mb_strtoupper($type), '', '', $room);
        })->values()->all();
    }

    /**
     * Scheduled research blocks only; unscheduled credit is reported in the summary.
     *
     * @param  array<string, mixed>|null  $workload
     * @return list<TimetableActivity>
     */
    private function researchBlocks(?array $workload): array
    {
        $blocks = [];
        foreach ($workload['research']['activities'] ?? [] as $activity) {
            foreach ($activity['blocks'] ?? [] as $block) {
                $blocks[] = TimetableActivity::fromTimes(
                    Weekday::from($block['day']), $block['time_start'], $block['time_end'],
                    'research:'.$activity['id'], 'RESEARCH', (string) $activity['title'],
                );
            }
        }

        return $blocks;
    }

    /**
     * Each offering once, however many times it meets.
     *
     * @param  Collection<int, array<string, mixed>>  $entries
     * @return list<TimetableCourseRow>
     */
    private function courses(Collection $entries): array
    {
        return $entries->pluck('course_offering')->filter()->unique('id')
            ->sortBy(fn (array $offering): string => ($offering['course']['course_code'] ?? '').' '.($offering['college_section']['label'] ?? ''))
            ->map(fn (array $offering): TimetableCourseRow => new TimetableCourseRow(
                (string) ($offering['course']['course_code'] ?? ''),
                (string) ($offering['course']['course_description'] ?? ''),
                (float) ($offering['course']['units'] ?? 0),
                (string) ($offering['college_section']['label'] ?? ''),
            ))->values()->all();
    }

    /**
     * Teaching and research rows. Missing designations, policies or formulas are named,
     * never treated as zero; exceeding a limit is a warning, never a reason to omit data.
     *
     * @param  array<string, mixed>|null  $workload
     * @return list<list<string|float|null>>
     */
    private function summaryRows(string $name, ?string $designation, ?array $workload): array
    {
        $policy = $workload['policy'] ?? null;
        $missing = match (true) {
            $designation === null => 'No designation for this term',
            $policy === null => 'Workload policy not configured',
            default => null,
        };

        $teaching = $workload['teaching_assessment'] ?? null;
        $research = $workload['research'] ?? null;
        $researchAssessment = $workload['research_assessment'] ?? null;
        $unscheduled = collect($research['activities'] ?? [])
            ->filter(fn (array $activity): bool => ($activity['blocks'] ?? []) === [])
            ->map(fn (array $activity): string => sprintf('%s (%s)', $activity['title'], number_format((float) $activity['credited_workload'], 2, '.', '')))
            ->implode('; ');

        return [
            [
                $name, $designation ?? 'Not assigned', 'Teaching',
                self::number($teaching['actual'] ?? null),
                self::number($teaching['limit'] ?? $policy['teaching_limit'] ?? null),
                self::number($teaching['excess'] ?? null),
                (string) ($policy['teaching_unit'] ?? ''),
                $missing ?? ($teaching === null ? 'Teaching formula not configured' : self::status($teaching, (string) $policy['teaching_unit'])),
                '',
            ],
            [
                $name, $designation ?? 'Not assigned', 'Research',
                self::number($research['credited_workload'] ?? '0'),
                self::number($researchAssessment['limit'] ?? $policy['research_limit'] ?? null),
                self::number($researchAssessment['excess'] ?? null),
                (string) ($policy['research_unit'] ?? ''),
                $missing ?? ($researchAssessment === null ? 'Research limit not configured' : self::status($researchAssessment, (string) $policy['research_unit'])),
                $unscheduled === '' ? '' : "Unscheduled credit: {$unscheduled}",
            ],
        ];
    }

    /** @param  array{status: string, excess: string}  $assessment */
    private static function status(array $assessment, string $unit): string
    {
        return match ($assessment['status']) {
            'exceeded' => trim("Warning: exceeds limit by {$assessment['excess']} {$unit}"),
            'at_limit' => 'At limit',
            default => 'Within limit',
        };
    }

    private static function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
