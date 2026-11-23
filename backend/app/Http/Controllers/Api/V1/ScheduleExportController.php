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
use App\Models\User;
use App\Services\AuditLog;
use App\Services\ScheduleVersions;
use Dedoc\Scramble\Attributes\QueryParameter;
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
        $version = ScheduleVersions::forExportOrFail($academicTerm->id, $request->versionId(), $request->canExportAnyFaculty());
        $ids = $request->facultyIds();
        $workbook = $export->build(
            $academicTerm,
            $version,
            ScheduleVersions::contents($academicTerm->id, $version),
            $ids,
            User::query()->whereKey($ids)->pluck('name', 'id')->all(),
        );

        AuditLog::export('export.faculty', $academicTerm, $version, ['faculty_ids' => $ids]);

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
        $version = ScheduleVersions::forExportOrFail($academicTerm->id, $request->versionId(), allowDrafts: true);
        ['section_ids' => $ids, 'program_id' => $program, 'college_year' => $year] = $request->selection();

        $sections = $export->sectionsOf($academicTerm, $ids, $program, $year);
        if ($sections->isEmpty()) {
            throw ValidationException::withMessages(['section_ids' => 'No sections of this term match the selection.']);
        }

        $workbook = $export->build($academicTerm, $version, ScheduleVersions::contents($academicTerm->id, $version), $sections);
        AuditLog::export('export.sections', $academicTerm, $version, ['section_ids' => $sections->modelKeys()]);

        return $this->download($workbook, $export->filename($academicTerm, $version));
    }

    /**
     * Complete workload workbook (.xlsx): index, every faculty and section timetable,
     * consolidated faculty workload and a filterable assignment sheet.
     */
    #[QueryParameter('version', description: 'Schedule version ID. Defaults to the latest published version.', type: 'int')]
    public function complete(ExportCompleteScheduleRequest $request, AcademicTerm $academicTerm, CompleteScheduleExport $export): StreamedResponse
    {
        $version = ScheduleVersions::forExportOrFail($academicTerm->id, $request->versionId(), allowDrafts: true);
        $workbook = $export->fromVersion($academicTerm, $version, now());
        AuditLog::export('export.complete', $academicTerm, $version, []);

        return $this->download($workbook, $export->filename($academicTerm, $version));
    }

    private function download(TimetableWorkbook $workbook, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($workbook): void {
            $workbook->save('php://output');
            $workbook->close();
        }, $filename, ['Content-Type' => self::XLSX]);
    }
}
