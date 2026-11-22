<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Export\QueueExportRequest;
use App\Jobs\BuildScheduleExport;
use App\Models\AcademicTerm;
use App\Permissions\V1\Abilities;
use App\Services\AuditLog;
use App\Services\ExportRuns;
use App\Services\ScheduleVersions;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Queued exports: request (202), poll the status, then download. A run is visible only
 * to the person who requested it.
 */
final class ExportRunController
{
    public function store(QueueExportRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        $version = ScheduleVersions::forExportOrFail($academicTerm->id, $request->versionId(), allowDrafts: true);
        $id = (string) Str::uuid();
        ExportRuns::query()->insert([
            'id' => $id,
            'academic_term_id' => $academicTerm->id,
            'schedule_version_id' => $version->id,
            'requested_by' => $request->user()->getKey(),
            'scope' => $request->validated('scope'),
            'status' => 'queued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        AuditLog::export("export.{$request->validated('scope')}", $academicTerm, $version, ['queued' => true, 'run' => $id]);

        BuildScheduleExport::dispatch($id);

        return response()->json(['id' => $id, 'status' => 'queued'], 202);
    }

    #[PathParameter('exportRun', type: 'string', format: 'uuid')]
    public function show(string $exportRun): JsonResponse
    {
        $run = $this->ownRun($exportRun);

        return response()->json([
            'id' => $run->id,
            'scope' => $run->scope,
            'status' => $run->status,
            'filename' => $run->filename,
            'error' => $run->error,
            'created_at' => $run->created_at,
            'updated_at' => $run->updated_at,
        ]);
    }

    #[PathParameter('exportRun', type: 'string', format: 'uuid')]
    public function download(string $exportRun): StreamedResponse
    {
        $run = $this->ownRun($exportRun);
        abort_unless($run->status === 'completed' && $run->file_path !== null, 409, 'This export is not ready yet.');
        abort_unless(Storage::disk(ExportRuns::DISK)->exists($run->file_path), 410, 'This export has expired. Request it again.');

        return Storage::disk(ExportRuns::DISK)->download($run->file_path, $run->filename, [
            'Content-Type' => ScheduleExportController::XLSX,
        ]);
    }

    private function ownRun(string $id): object
    {
        Gate::authorize(Abilities::SCHEDULE_EXPORTS_COMPLETE);
        abort_unless(Str::isUuid($id), 404);

        return ExportRuns::query()->where('id', $id)->where('requested_by', request()->user()->getKey())->first()
            ?? abort(404);
    }
}
