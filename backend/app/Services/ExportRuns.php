<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Queued workbook builds: queued → running → completed | failed. Finished files sit on the
 * local disk under exports/ and are removed with their row after a day.
 */
final class ExportRuns
{
    public const string DISK = 'local';

    public const int KEEP_HOURS = 24;

    public static function query(): Builder
    {
        return DB::table('export_runs');
    }

    public static function path(string $id): string
    {
        return "exports/{$id}.xlsx";
    }

    /** Deletes old runs and their files; returns how many runs were removed. */
    public static function prune(): int
    {
        $old = self::query()->where('created_at', '<', now()->subHours(self::KEEP_HOURS))->get(['id', 'file_path']);
        foreach ($old as $run) {
            if ($run->file_path !== null) {
                Storage::disk(self::DISK)->delete($run->file_path);
            }
        }

        return self::query()->whereIn('id', $old->pluck('id'))->delete();
    }
}
