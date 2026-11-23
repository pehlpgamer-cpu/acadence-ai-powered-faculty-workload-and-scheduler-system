<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\GenerationFailed;
use App\Services\Scheduling\DeepSeekScheduleProvider;
use App\Services\Scheduling\GenerationProvider;
use App\Services\Scheduling\OllamaScheduleProvider;
use App\Services\Scheduling\PersistGeneratedSchedule;
use App\Services\Scheduling\ScheduleGeneration;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class GenerateSchedule implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 75;

    public bool $failOnTimeout = true;

    private ?string $encryptedApiKey = null;

    public function __construct(
        public string $runId,
        GenerationProvider $provider = GenerationProvider::OpenAi,
        #[\SensitiveParameter] ?string $apiKey = null,
    ) {
        if ($provider === GenerationProvider::DeepSeek && $apiKey !== null) {
            $this->encryptedApiKey = Crypt::encryptString($apiKey);
        }

        $this->timeout = match ($provider) {
            GenerationProvider::Ollama => 2 * OllamaScheduleProvider::REQUEST_TIMEOUT + 30,
            GenerationProvider::DeepSeek => 2 * DeepSeekScheduleProvider::REQUEST_TIMEOUT + 30,
            GenerationProvider::OpenAi => $this->timeout,
        };
    }

    public function handle(ScheduleGeneration $generation, PersistGeneratedSchedule $persist, OllamaScheduleProvider $ollama): void
    {
        $runs = DB::table('schedule_generation_runs')->where('id', $this->runId);
        if (! (clone $runs)->where('status', 'queued')->update(['status' => 'running', 'updated_at' => now()])) {
            return;
        }

        $run = $runs->first();
        $settings = json_decode($run->settings, true, flags: JSON_THROW_ON_ERROR);
        try {
            $provider = match ($settings['provider'] ?? null) {
                GenerationProvider::Ollama->value => $ollama,
                GenerationProvider::DeepSeek->value => new DeepSeekScheduleProvider($this->deepSeekKey()),
                default => null,
            };
            $input = $generation->inputs($run->academic_term_id, $settings['section_ids'] ?? null);
            $issues = $generation->inputIssues($input);
            if ($issues !== []) {
                throw new GenerationFailed(implode(' ', $issues));
            }

            $errors = [];
            for ($attempt = 0; $attempt < 2; $attempt++) {
                try {
                    $candidate = $generation->propose([...$input, 'previous_errors' => $errors], $provider);
                    if ($candidate['unresolved'] !== []) {
                        throw new GenerationFailed(implode(' ', $candidate['unresolved']));
                    }
                    $persist->save($run, $settings, $input, $candidate);

                    return;
                } catch (ValidationException|GenerationFailed $exception) {
                    $errors = [mb_substr($exception->getMessage(), 0, 1500)];
                }
            }

            $this->recordFailure($errors[0]);
        } catch (GenerationFailed $exception) {
            $this->recordFailure($exception->getMessage());
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->recordFailure('Generation stopped unexpectedly. Check the queue worker and retry.');
    }

    private function deepSeekKey(): string
    {
        if ($this->encryptedApiKey === null) {
            throw new GenerationFailed('Start a new DeepSeek run and enter an API key.');
        }

        try {
            return Crypt::decryptString($this->encryptedApiKey);
        } catch (DecryptException) {
            throw new GenerationFailed('The DeepSeek API key could not be loaded. Start a new run.');
        }
    }

    private function recordFailure(string $error): void
    {
        DB::table('schedule_generation_runs')->where('id', $this->runId)
            ->whereIn('status', ['queued', 'running'])->update([
                'status' => 'failed', 'error' => mb_substr($error, 0, 1500), 'updated_at' => now(),
            ]);
    }
}
