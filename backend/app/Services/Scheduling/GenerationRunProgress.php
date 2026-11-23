<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use Illuminate\Support\Facades\DB;

final class GenerationRunProgress
{
    public static function event(string $stage, string $message, ?int $attempt = null, array $details = [], array $counts = []): array
    {
        return [
            'stage' => $stage,
            'message' => $message,
            'at' => now()->toISOString(),
            'attempt' => $attempt,
            'details' => array_map(fn (string $detail) => mb_substr($detail, 0, 500), array_slice($details, 0, 10)),
            'counts' => $counts,
        ];
    }

    public static function encode(array $events): string
    {
        return json_encode($events, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** The terminal event and status are committed together, including when saving a draft. */
    public static function record(string $id, array $event, array $changes = [], bool $staleOnly = false): bool
    {
        return DB::transaction(function () use ($id, $event, $changes, $staleOnly): bool {
            $run = DB::table('schedule_generation_runs')->where('id', $id)
                ->whereIn('status', ($changes['status'] ?? null) === 'failed' ? ['queued', 'running'] : ['running'])
                ->when($staleOnly, fn ($query) => $query->where('updated_at', '<', now()->subMinutes(15)));
            $row = (clone $run)->lockForUpdate()->first(['activity']);
            if ($row === null) {
                return false;
            }

            $events = json_decode($row->activity ?? '[]', true, flags: JSON_THROW_ON_ERROR);
            $run->update($changes + [
                'activity' => self::encode([...$events, $event]),
                'updated_at' => now(),
            ]);

            return true;
        });
    }

    public static function fail(string $id, string $reason, bool $staleOnly = false): void
    {
        self::record($id, self::event('failed', 'Generation stopped before a draft was saved.', details: [$reason]), [
            'status' => 'failed',
            'error' => mb_substr($reason, 0, 1500),
        ], staleOnly: $staleOnly);
    }

    public static function expire(string $termId, ?string $id = null): void
    {
        $expired = DB::table('schedule_generation_runs')->where('academic_term_id', $termId)
            ->when($id !== null, fn ($query) => $query->where('id', $id))
            ->whereIn('status', ['queued', 'running'])->where('updated_at', '<', now()->subMinutes(15))
            ->pluck('id');

        foreach ($expired as $runId) {
            self::fail($runId, 'The queue stopped reporting progress. Check that a queue worker is running, then start a new run.', staleOnly: true);
        }
    }
}
