<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exports\CompleteScheduleExport;
use App\Models\AcademicTerm;
use App\Services\ExportRuns;
use App\Services\ScheduleVersions;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Builds a large workbook off the request cycle and stores it for download.
 * The version was fixed when the run was requested, so a later publish never changes it.
 */
final class BuildScheduleExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public string $runId) {}

    public function handle(CompleteScheduleExport $export): void
    {
        $runs = ExportRuns::query()->where('id', $this->runId);
        if (! (clone $runs)->where('status', 'queued')->update(['status' => 'running', 'updated_at' => now()])) {
            return;
        }
        $run = $runs->first();

        $term = AcademicTerm::query()->findOrFail($run->academic_term_id);
        $version = ScheduleVersions::forTerm($term->id)->where('id', $run->schedule_version_id)
            ->first(['id', 'version', 'status', 'published_at', 'snapshot']);
        $path = ExportRuns::path($run->id);
        $disk = Storage::disk(ExportRuns::DISK);
        $disk->makeDirectory('exports');

        $workbook = $export->fromVersion($term, $version, now());
        $workbook->save($disk->path($path));
        $workbook->close();

        $runs->update([
            'status' => 'completed',
            'file_path' => $path,
            'filename' => $export->filename($term, $version),
            'updated_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        ExportRuns::query()->where('id', $this->runId)->whereIn('status', ['queued', 'running'])->update([
            'status' => 'failed',
            'error' => 'The workbook could not be built. Try again; if it keeps failing, check the worker log.',
            'updated_at' => now(),
        ]);
    }
}
