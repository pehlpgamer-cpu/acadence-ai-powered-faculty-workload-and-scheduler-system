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
use App\Services\Scheduling\ScheduleProvider;
use App\Services\Scheduling\WorkloadPlanner;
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

    public function handle(ScheduleGeneration $generation, PersistGeneratedSchedule $persist, OllamaScheduleProvider $ollama, WorkloadPlanner $planner): void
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
            $allTypes = ($settings['workload_type_id'] ?? null) === null;
            $input = $generation->inputs($run->academic_term_id, $settings['section_ids'] ?? null, $allTypes);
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

            if ($allTypes) {
                $this->generateAllTypes($run, $settings, $input, $generation, $provider, $planner, $persist);

                return;
            }

            $errors = [];
            $canRepair = true;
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
                    $canRepair = ! ($exception instanceof GenerationFailed) || $exception->retryable;
                    $retry = $attempt === 1 && $canRepair;
                    GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                        'rejected',
                        $retry ? 'Attempt rejected. Retrying with the issues below.' : 'The AI proposal was rejected.',
                        $attempt,
                        $errors,
                    ));
                    if (! $retry) {
                        break;
                    }
                }
            }

            if ($canRepair && GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                'planning', 'Trying backend placements after the AI attempts did not produce a valid draft.',
            ))) {
                $candidate = $planner->plan($input, singleType: $settings['workload_type_id']);
                $persist->save($run, $settings, $input, $candidate, 2);

                return;
            }
            GenerationRunProgress::fail($run->id, $errors[0] ?? 'The provider did not produce a valid draft.');
        } catch (GenerationFailed|ValidationException $exception) {
            GenerationRunProgress::fail($run->id, $exception->getMessage());
        }
    }

    private function generateAllTypes(
        object $run,
        array $settings,
        array $input,
        ScheduleGeneration $generation,
        ?ScheduleProvider $provider,
        WorkloadPlanner $planner,
        PersistGeneratedSchedule $persist,
    ): void {
        GenerationRunProgress::record($run->id, GenerationRunProgress::event(
            'planning', 'Checking feasible placements for lecture, laboratory, research, and other workload.', 1,
        ));
        $candidate = null;
        try {
            $candidate = $planner->plan($input);
        } catch (GenerationFailed $exception) {
            if (! $exception->retryable) {
                throw $exception;
            }
            GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                'planning', 'The initial search could not place all workload. Trying AI preferences.', 1, [$exception->getMessage()],
            ));
        }

        if (! GenerationRunProgress::record($run->id, GenerationRunProgress::event(
            'requesting', 'Waiting for AI placement preferences. The backend checks all proposed times.', 1,
        ))) {
            return;
        }

        try {
            $hints = $generation->propose([...$input, 'previous_errors' => []], $provider);
            $candidate = $planner->plan($input, $hints);
            $detail = 'The backend applied compatible AI preferences and filled the remaining placements.';
        } catch (GenerationFailed $exception) {
            if ($candidate === null) {
                throw $exception;
            }
            $detail = 'The backend completed placement from the workload requirements after the provider or its preferences could not be used.';
            GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                'planning', $detail, 1, [$exception->getMessage()],
            ));
        }
        GenerationRunProgress::record($run->id, GenerationRunProgress::event(
            'validating', $detail.' Checking the final draft against the current term.', 1,
            counts: [
                'proposed_teaching' => count($candidate['teaching']),
                'proposed_research' => count($candidate['research']),
                'proposed_workload' => count($candidate['workload']),
                'unresolved' => 0,
            ],
        ));
        $persist->save($run, $settings, $input, $candidate, 1);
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
