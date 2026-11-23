<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\GenerationFailed;
use App\Services\Scheduling\DeepSeekScheduleProvider;
use App\Services\Scheduling\GenerationProvider;
use App\Services\Scheduling\GenerationRunProgress;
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
            GenerationRunProgress::record($run->id, GenerationRunProgress::event('preparing', 'Queue worker started. Checking workload inputs.'));
            $provider = match ($settings['provider'] ?? null) {
                GenerationProvider::Ollama->value => $ollama,
                GenerationProvider::DeepSeek->value => new DeepSeekScheduleProvider($this->deepSeekKey()),
                default => null,
            };
            $input = $generation->inputs($run->academic_term_id, $settings['section_ids'] ?? null);
            $counts = [
                'offerings' => count($input['offerings']),
                'faculty' => count($input['faculty']),
                'rooms' => count($input['rooms']),
                'retained_entries' => count($input['fixed_entries']),
                'research_blocks' => count($input['research_blocks']),
                'required_minutes' => array_sum(array_column($input['offerings'], 'required_minutes')),
            ];
            $issues = $generation->inputIssues($input);
            GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                'inputs_checked',
                $issues === [] ? 'Input checks passed.' : 'Input checks found missing requirements.',
                details: $issues,
                counts: $counts,
            ));
            if ($issues !== []) {
                GenerationRunProgress::fail($run->id, $issues[0]);

                return;
            }

            $errors = [];
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                try {
                    if (! GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                        'requesting', 'Waiting for the provider to propose workload placements.', $attempt,
                    ))) {
                        return;
                    }

                    $candidate = $generation->propose([...$input, 'previous_errors' => $errors], $provider);
                    GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                        'validating', 'Provider responded. Checking overlaps, eligibility, availability, and contact time.', $attempt,
                        counts: [
                            'proposed_teaching' => count($candidate['teaching']),
                            'proposed_research' => count($candidate['research']),
                            'unresolved' => count($candidate['unresolved']),
                        ],
                    ));
                    if ($candidate['unresolved'] !== []) {
                        throw ValidationException::withMessages(['unresolved' => $candidate['unresolved']]);
                    }
                    $persist->save($run, $settings, $input, $candidate, $attempt);

                    return;
                } catch (ValidationException|GenerationFailed $exception) {
                    $messages = $exception instanceof ValidationException
                        ? array_merge(...array_values($exception->errors()))
                        : [$exception->getMessage()];
                    $errors = array_map(fn (string $message) => mb_substr($message, 0, 500), array_slice($messages, 0, 10));
                    $retry = $attempt === 1 && (! ($exception instanceof GenerationFailed) || $exception->retryable);
                    GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                        'rejected',
                        $retry ? 'Attempt rejected. Retrying with the issues below.' : 'Attempt rejected. The draft was left unchanged.',
                        $attempt,
                        $errors,
                    ));
                    if (! $retry) {
                        break;
                    }
                }
            }

            GenerationRunProgress::fail($run->id, $errors[0] ?? 'The provider did not produce a valid draft.');
        } catch (GenerationFailed $exception) {
            GenerationRunProgress::fail($run->id, $exception->getMessage());
        }
    }

    public function failed(?Throwable $exception): void
    {
        GenerationRunProgress::fail($this->runId, 'Generation stopped unexpectedly. Check the queue worker and retry.');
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
}
