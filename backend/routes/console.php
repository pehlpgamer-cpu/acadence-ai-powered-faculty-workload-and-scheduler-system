<?php

use App\Services\ExportRuns;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expired Sanctum tokens stop working at once; this only keeps the table small.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Queued exports keep their files for a day.
Schedule::call(fn () => ExportRuns::prune())->hourly()->name('exports:prune')->withoutOverlapping();

// Failed jobs stay 30 days for inspection and retry (queue:retry), then go.
Schedule::command('queue:prune-failed --hours=720')->daily();

// Logs a warning (QueueBusy) when jobs pile up, e.g. when no worker is running.
Schedule::command('queue:monitor '.config('queue.default').':default --max=100')->everyFiveMinutes();
