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
use App\Models\CollegeSection;
use Illuminate\Support\Collection;

/**
 * Year-and-section workbook: one timetable sheet per selected section with only that
 * section's teaching sessions (instructor and room on each), and the reference course
 * table with each offering's units counted once. No research blocks, no workload sheets.
 */
final class SectionScheduleExport
{
    use DescribesScheduleVersion;

    /**
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @param  Collection<int, CollegeSection>  $sections  Already filtered and ordered; `program` loaded.
     */
    public function build(AcademicTerm $term, object $version, array $contents, Collection $sections): TimetableWorkbook
    {
        $teaching = collect($contents['entries'] ?? [])
            ->filter(fn (array $entry): bool => ($entry['course_offering'] ?? null) !== null)
            ->groupBy(fn (array $entry): string => (string) $entry['course_offering']['college_section_id']);
        $caption = $this->caption($term, $version);

        $workbook = new TimetableWorkbook;
        foreach ($sections as $section) {
            $own = $teaching->get($section->id, collect());
            $workbook->addTimetable(new TimetableSheet(
                $section->label,
                [
                    'CLASS SCHEDULE',
                    $section->label,
                    implode(' · ', array_filter([$section->program?->name, "{$section->student_quantity} students"])),
                    $caption,
                ],
                $this->sessions($own),
                $this->courses($own),
            ));
        }

        return $workbook;
    }

    public function filename(AcademicTerm $term, object $version): string
    {
        return $this->versionFilename('section timetables', $term, $version);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $entries
     * @return list<TimetableActivity>
     */
    private function sessions(Collection $entries): array
    {
        return $entries->map(fn (array $entry): TimetableActivity => new TimetableActivity(
            Weekday::from($entry['day']),
            TimetableActivity::minutes($entry['time_start']),
            TimetableActivity::minutes($entry['time_end']),
            'offering:'.$entry['course_offering']['id'],
            (string) ($entry['course_offering']['course']['course_code'] ?? 'COURSE'),
            (string) ($entry['course_offering']['course']['course_description'] ?? ''),
            (string) ($entry['faculty']['name'] ?? 'TBA'),
            (string) ($entry['room']['name'] ?? ''),
        ))->values()->all();
    }

    /**
     * One row per offering however often it meets; every instructor who teaches it is listed.
     *
     * @param  Collection<int, array<string, mixed>>  $entries
     * @return list<TimetableCourseRow>
     */
    private function courses(Collection $entries): array
    {
        return $entries->groupBy(fn (array $entry): string => (string) $entry['course_offering']['id'])
            ->map(function (Collection $meetings): TimetableCourseRow {
                $course = $meetings->first()['course_offering']['course'] ?? [];

                return new TimetableCourseRow(
                    (string) ($course['course_code'] ?? ''),
                    (string) ($course['course_description'] ?? ''),
                    (float) ($course['units'] ?? 0),
                    $meetings->pluck('faculty.name')->filter()->unique()->sort()->implode(', ') ?: 'TBA',
                );
            })
            ->sortBy(fn (TimetableCourseRow $row): string => $row->code)
            ->values()->all();
    }
}
