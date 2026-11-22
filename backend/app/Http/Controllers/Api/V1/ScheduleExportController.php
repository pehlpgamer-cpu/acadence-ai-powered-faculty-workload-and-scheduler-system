<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exports\CompleteScheduleExport;
use App\Exports\FacultyScheduleExport;
use App\Exports\SectionScheduleExport;
use App\Exports\Timetable\TimetableWorkbook;
use App\Http\Requests\Api\V1\Export\ExportCompleteScheduleRequest;
use App\Http\Requests\Api\V1\Export\ExportFacultyScheduleRequest;
use App\Http\Requests\Api\V1\Export\ExportSectionScheduleRequest;
use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\ScheduleVersions;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ScheduleExportController
{
    public const string XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * Faculty-only timetable workbook (.xlsx) for one schedule version of the term.
     */
    #[QueryParameter('faculty_ids[]', description: 'Faculty user IDs. Optional for self-service (defaults to you).', type: 'array<int>')]
    #[QueryParameter('version', description: 'Schedule version ID. Defaults to the latest published version.', type: 'int')]
    public function faculty(ExportFacultyScheduleRequest $request, AcademicTerm $academicTerm, FacultyScheduleExport $export): StreamedResponse
    {
        $version = $this->version($academicTerm, $request->versionId(), $request->canExportAnyFaculty());
        $ids = $request->facultyIds();
        $workbook = $export->build(
            $academicTerm,
            $version,
            ScheduleVersions::contents($academicTerm->id, $version),
            $ids,
            User::query()->whereKey($ids)->pluck('name', 'id')->all(),
        );

        $this->audit('export.faculty', $academicTerm, $version, ['faculty_ids' => $ids]);

        return $this->download($workbook, $export->filename($academicTerm, $version));
    }

    /**
     * Year-and-section timetable workbook (.xlsx): one sheet per matching section.
     */
    #[QueryParameter('section_ids[]', description: 'Section IDs of this term.', type: 'array<string>')]
    #[QueryParameter('program_id', description: 'Only sections of this program.', type: 'string')]
    #[QueryParameter('college_year', description: 'Only sections of this year level (1-4).', type: 'int')]
    #[QueryParameter('version', description: 'Schedule version ID. Defaults to the latest published version.', type: 'int')]
    public function sections(ExportSectionScheduleRequest $request, AcademicTerm $academicTerm, SectionScheduleExport $export): StreamedResponse
    {
        $version = $this->version($academicTerm, $request->versionId(), allowDrafts: true);
        ['section_ids' => $ids, 'program_id' => $program, 'college_year' => $year] = $request->selection();

        $sections = $this->sectionsOf($academicTerm, $ids, $program, $year);
        if ($sections->isEmpty()) {
            throw ValidationException::withMessages(['section_ids' => 'No sections of this term match the selection.']);
        }

        $workbook = $export->build($academicTerm, $version, ScheduleVersions::contents($academicTerm->id, $version), $sections);
        $this->audit('export.sections', $academicTerm, $version, ['section_ids' => $sections->modelKeys()]);

        return $this->download($workbook, $export->filename($academicTerm, $version));
    }

    /**
     * Complete workload workbook (.xlsx): index, every faculty and section timetable,
     * consolidated faculty workload and a filterable assignment sheet.
     */
    #[QueryParameter('version', description: 'Schedule version ID. Defaults to the latest published version.', type: 'int')]
    public function complete(ExportCompleteScheduleRequest $request, AcademicTerm $academicTerm, CompleteScheduleExport $export): StreamedResponse
    {
        $version = $this->version($academicTerm, $request->versionId(), allowDrafts: true);
        $contents = ScheduleVersions::contents($academicTerm->id, $version);
        $ids = collect($contents['entries'])->pluck('faculty_id')
            ->concat(collect($contents['faculty_workloads'])->pluck('faculty_id'))
            ->unique()->values();

        $workbook = $export->build(
            $academicTerm,
            $version,
            $contents,
            $this->sectionsOf($academicTerm),
            User::query()->whereKey($ids)->pluck('name', 'id')->all(),
            now(),
        );
        $this->audit('export.complete', $academicTerm, $version, ['faculty' => $ids->count()]);

        return $this->download($workbook, $export->filename($academicTerm, $version));
    }

    /**
     * Sections of the term ordered program, year, section code; filters narrow together.
     *
     * @param  list<string>|null  $ids
     * @return Collection<int, CollegeSection>
     */
    private function sectionsOf(AcademicTerm $term, ?array $ids = null, ?string $program = null, ?int $year = null): Collection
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

    private function version(AcademicTerm $term, ?int $versionId, bool $allowDrafts): object
    {
        return ScheduleVersions::forExport($term->id, $versionId, $allowDrafts)
            ?? throw ValidationException::withMessages(['version' => $versionId === null
                ? 'This term has no published schedule yet.'
                : 'Pick a schedule version of this term.']);
    }

    /** @param  array<string, mixed>  $scope */
    private function audit(string $action, AcademicTerm $term, object $version, array $scope): void
    {
        AuditLog::record($action, 'schedule_version', $version->id, context: [
            'version' => $version->version,
            'status' => $version->status,
            ...$scope,
        ], termId: $term->id);
    }

    private function download(TimetableWorkbook $workbook, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($workbook): void {
            $workbook->save('php://output');
            $workbook->close();
        }, $filename, ['Content-Type' => self::XLSX]);
    }
}
