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
        $workbook = new TimetableWorkbook;
        $this->addTimetables($workbook, $term, $version, $contents, $sections);

        return $workbook;
    }

    /**
     * One timetable sheet per section, in the given order.
     *
     * @param  array{entries: list<array<string, mixed>>, faculty_workloads: list<array<string, mixed>>}  $contents
     * @param  Collection<int, CollegeSection>  $sections
     * @return list<array{section: CollegeSection, sheet: string}>
     */
    public function addTimetables(TimetableWorkbook $workbook, AcademicTerm $term, object $version, array $contents, Collection $sections): array
    {
        $teaching = collect($contents['entries'] ?? [])
            ->filter(fn (array $entry): bool => ($entry['course_offering'] ?? null) !== null)
            ->groupBy(fn (array $entry): string => (string) $entry['course_offering']['college_section_id']);
        $caption = $this->caption($term, $version);

        return $sections->map(function (CollegeSection $section) use ($workbook, $teaching, $caption): array {
            $own = $teaching->get($section->id, collect());
            $sheet = $workbook->addTimetable(new TimetableSheet(
                $section->label,
                [
                    'CLASS SCHEDULE',
                    $section->label,
                    $this->sectionDetails($section),
                    $caption,
                ],
                $this->sessions($own),
                $this->courses($own),
            ));

            return ['section' => $section, 'sheet' => $sheet->getTitle()];
        })->values()->all();
    }

    public function sectionDetails(CollegeSection $section): string
    {
        return implode(' · ', array_filter([$section->program?->name, "{$section->student_quantity} students"]));
    }

    /**
     * Sections of the term ordered program, year, section code; the filters narrow together.
     *
     * @param  list<string>|null  $ids
     * @return Collection<int, CollegeSection>
     */
    public function sectionsOf(AcademicTerm $term, ?array $ids = null, ?string $program = null, ?int $year = null): Collection
    {
        return CollegeSection::query()
            ->with('program')
            ->where('academic_term_id', $term->id)
            ->when($ids !== null, fn ($query) => $query->whereKey($ids))
            ->when($program !== null, fn ($query) => $query->where('program_id', $program))
            ->when($year !== null, fn ($query) => $query->where('college_year', $year))
            ->get()
            ->sortBy([
                fn (CollegeSection $a, CollegeSection $b): int => ($a->program?->code ?? '') <=> ($b->program?->code ?? ''),
                fn (CollegeSection $a, CollegeSection $b): int => $a->college_year <=> $b->college_year,
                fn (CollegeSection $a, CollegeSection $b): int => strnatcmp((string) ($a->section_code ?? $a->section_number), (string) ($b->section_code ?? $b->section_number)),
            ])
            ->values();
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
