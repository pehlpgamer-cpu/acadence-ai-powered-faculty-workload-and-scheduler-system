<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\GenerationFailed;
use App\Services\Scheduling\DeepSeekScheduleProvider;
use App\Enums\GenerationProvider;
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
            $input = $generation->inputs($run->academic_term_id, $settings['section_ids'] ?? null, $allTypes, $settings['options'] ?? []);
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

            $this->generateWithPlanner($run, $settings, $input, $generation, $provider, $planner, $persist);
        } catch (GenerationFailed|ValidationException $exception) {
            GenerationRunProgress::fail($run->id, $exception->getMessage());
        }
    }

    private function generateWithPlanner(
        object $run,
        array $settings,
        array $input,
        ScheduleGeneration $generation,
        ?ScheduleProvider $provider,
        WorkloadPlanner $planner,
        PersistGeneratedSchedule $persist,
    ): void {
        GenerationRunProgress::record($run->id, GenerationRunProgress::event(
            'planning', 'Checking placements against faculty capacity and availability.', 1,
        ));
        $candidate = null;
        $placementFailure = null;
        try {
            $candidate = $planner->plan($input, singleType: $settings['workload_type_id'] ?? null);
        } catch (GenerationFailed $exception) {
            if (! $exception->retryable) {
                throw $exception;
            }
            $placementFailure = $exception;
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
            $candidate = $planner->plan($input, $hints, $settings['workload_type_id'] ?? null);
            $detail = 'The backend applied compatible AI preferences and filled the remaining placements.';
        } catch (GenerationFailed $exception) {
            if ($candidate === null) {
                GenerationRunProgress::record($run->id, GenerationRunProgress::event(
                    'planning', 'AI placement preferences could not produce a valid draft.', 1, [$exception->getMessage()],
                ));

                throw $placementFailure ?? $exception;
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
