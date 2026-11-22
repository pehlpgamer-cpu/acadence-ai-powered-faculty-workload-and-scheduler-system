<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exports\FacultyScheduleExport;
use App\Http\Requests\Api\V1\Export\ExportFacultyScheduleRequest;
use App\Models\AcademicTerm;
use App\Models\User;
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
        $version = ScheduleVersions::forExport($academicTerm->id, $request->versionId(), $request->canExportAnyFaculty());
        if ($version === null) {
            throw ValidationException::withMessages(['version' => $request->versionId() === null
                ? 'This term has no published schedule yet.'
                : 'Pick a schedule version of this term.']);
        }

        $ids = $request->facultyIds();
        $workbook = $export->build(
            $academicTerm,
            $version,
            ScheduleVersions::contents($academicTerm->id, $version),
            $ids,
            User::query()->whereKey($ids)->pluck('name', 'id')->all(),
        );

        return response()->streamDownload(function () use ($workbook): void {
            $workbook->save('php://output');
            $workbook->close();
        }, $export->filename($academicTerm, $version), ['Content-Type' => self::XLSX]);
    }
}
