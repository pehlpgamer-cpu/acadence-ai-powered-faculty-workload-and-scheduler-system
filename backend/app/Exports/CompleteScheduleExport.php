<?php

declare(strict_types=1);

namespace App\Exports;

use App\Enums\Weekday;
use App\Exports\Concerns\DescribesScheduleVersion;
use App\Exports\Timetable\TimetableActivity;
use App\Exports\Timetable\TimetableWorkbook;
use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\User;
use App\Services\ScheduleVersions;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The complete workload schedule of one term and version in one workbook:
 * an index linking every sheet, one timetable per faculty member, one per section,
 * the consolidated faculty workload sheet and a filterable assignment sheet.
 *
 * Totals never double-count: workload is totalled per faculty only, units per section
 * only, and the assignment sheet shows an offering's units on its first meeting only.
 */
final class CompleteScheduleExport
{
    use DescribesScheduleVersion;

    public const array ASSIGNMENT_HEADINGS = [
        'DAY', 'START', 'END', 'MINUTES', 'FACULTY', 'ACTIVITY', 'COURSE CODE', 'DESCRIPTION', 'SECTION', 'ROOM', 'UNITS',
    ];

    public function __construct(
        private readonly FacultyScheduleExport $faculty,
        private readonly SectionScheduleExport $sections,
    ) {}

    /**
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @param  Collection<int, CollegeSection>  $sections  Every section of the term, ordered; `program` loaded.
     * @param  array<int, string>  $names  Current faculty names, for anyone the version does not name.
     */
    public function build(AcademicTerm $term, object $version, array $contents, Collection $sections, array $names, CarbonInterface $exportedAt): TimetableWorkbook
    {
        $workbook = new TimetableWorkbook;
        $caption = $this->caption($term, $version);

        $faculty = $this->faculty->addTimetables($workbook, $term, $version, $contents, $this->facultyIds($contents), $names);
        $sectionSheets = $this->sections->addTimetables($workbook, $term, $version, $contents, $sections);
        $workload = $workbook->addTable('Faculty workload', "Faculty workload · {$caption}", FacultyScheduleExport::SUMMARY_HEADINGS, $this->faculty->summary($faculty), filter: true);
        $assignments = $workbook->addTable(
            'Assignments',
            "Assignments · {$caption} · units appear once per offering",
            self::ASSIGNMENT_HEADINGS,
            $this->assignments($contents),
            filter: true,
        );

        $workbook->addIndex('Index', [
            'COMPLETE WORKLOAD SCHEDULE',
            $term->displayName(),
            "Schedule version {$version->version} · ".$this->state($version),
            'Exported '.$exportedAt->format('Y-m-d H:i T'),
        ], [
            ['Summary', 'Faculty workload', 'Teaching and research actuals, limits, excess and warnings', $workload->getTitle()],
            ['Summary', 'Assignments', 'Every scheduled meeting, ready to filter', $assignments->getTitle()],
            ...array_map(fn (array $row): array => ['Faculty', $row['name'], $row['designation'] ?? 'No designation', $row['sheet']], $faculty),
            ...array_map(fn (array $row): array => ['Section', $row['section']->label, $this->sections->sectionDetails($row['section']), $row['sheet']], $sectionSheets),
        ]);

        return $workbook;
    }

    /**
     * Loads everything for one term and version, then builds the workbook. Used by the
     * download endpoint and by the queued export job alike.
     */
    public function fromVersion(AcademicTerm $term, object $version, CarbonInterface $exportedAt): TimetableWorkbook
    {
        $contents = ScheduleVersions::contents($term->id, $version);
        $ids = $this->facultyIds($contents);

        return $this->build(
            $term,
            $version,
            $contents,
            $this->sections->sectionsOf($term),
            User::query()->whereKey($ids)->pluck('name', 'id')->all(),
            $exportedAt,
        );
    }

    public function filename(AcademicTerm $term, object $version): string
    {
        return $this->versionFilename('complete workload schedule', $term, $version);
    }

    /**
     * Everyone the version knows about: teachers, designated faculty and researchers.
     *
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @return list<int>
     */
    private function facultyIds(array $contents): array
    {
        return collect($contents['faculty_workloads'] ?? [])->pluck('faculty_id')
            ->concat(collect($contents['entries'] ?? [])->pluck('faculty_id'))
            ->filter()->map(fn (mixed $id): int => (int) $id)->unique()->values()->all();
    }

    private function state(object $version): string
    {
        return match ($version->status) {
            'draft' => 'Draft (not published)',
            'published' => 'Published'.($version->published_at ? " {$version->published_at}" : ''),
            default => ucfirst((string) $version->status),
        };
    }

    /**
     * One row per scheduled meeting and research block, in timetable order.
     *
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @return list<list<string|int|float|null>>
     */
    private function assignments(array $contents): array
    {
        $names = collect($contents['faculty_workloads'] ?? [])->pluck('faculty_name', 'faculty_id');
        $rows = [];

        foreach ($contents['entries'] ?? [] as $entry) {
            $offering = $entry['course_offering'] ?? null;
            $rows[] = [
                'sort' => [$entry['day'], $entry['time_start']],
                'offering' => $offering['id'] ?? null,
                'units' => isset($offering['course']['units']) ? (float) $offering['course']['units'] : null,
                'values' => [
                    $entry['day'], $entry['time_start'], $entry['time_end'],
                    (string) ($entry['faculty']['name'] ?? $names->get($entry['faculty_id']) ?? ''),
                    $offering !== null ? 'Teaching' : (string) ($entry['workload_type']['type'] ?? 'Workload'),
                    (string) ($offering['course']['course_code'] ?? ''),
                    (string) ($offering['course']['course_description'] ?? ''),
                    (string) ($offering['college_section']['label'] ?? ''),
                    (string) ($entry['room']['name'] ?? ''),
                ],
            ];
        }

        foreach ($contents['faculty_workloads'] ?? [] as $workload) {
            foreach ($workload['research']['activities'] ?? [] as $activity) {
                foreach ($activity['blocks'] ?? [] as $block) {
                    $rows[] = [
                        'sort' => [$block['day'], $block['time_start']],
                        'offering' => null,
                        'units' => null,
                        'values' => [
                            $block['day'], $block['time_start'], $block['time_end'],
                            (string) ($workload['faculty_name'] ?? ''), 'Research', '', (string) $activity['title'], '', '',
                        ],
                    ];
                }
            }
        }

        usort($rows, fn (array $a, array $b): int => [Weekday::from($a['sort'][0])->position(), TimetableActivity::minutes($a['sort'][1]), $a['values'][3]]
            <=> [Weekday::from($b['sort'][0])->position(), TimetableActivity::minutes($b['sort'][1]), $b['values'][3]]);

        $counted = [];

        return array_map(function (array $row) use (&$counted): array {
            [$day, $start, $end, $faculty, $activity, $code, $description, $section, $room] = $row['values'];
            $startMinute = TimetableActivity::minutes($start);
            $endMinute = TimetableActivity::minutes($end);
            $units = null;
            if ($row['offering'] !== null && ! isset($counted[$row['offering']])) {
                $counted[$row['offering']] = true;
                $units = $row['units'];
            }

            return [
                Weekday::from($day)->label(),
                sprintf('%02d:%02d', intdiv($startMinute, 60), $startMinute % 60),
                sprintf('%02d:%02d', intdiv($endMinute, 60), $endMinute % 60),
                $endMinute - $startMinute,
                $faculty, $activity, $code, $description, $section, $room, $units,
            ];
        }, $rows);
    }
}
