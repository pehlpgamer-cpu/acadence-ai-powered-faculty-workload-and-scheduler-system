<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Dedoc\Scramble\Attributes\QueryParameter;
use App\Http\Requests\Api\V1\StartScheduleGenerationRequest;
use App\Http\Requests\Api\V1\CheckScheduleGenerationRequest;
use App\Jobs\GenerateSchedule;
use App\Models\AcademicTerm;
use App\Permissions\V1\Abilities;
use App\Services\AuditLog;
use App\Services\ScheduleVersions;
use App\Enums\GenerationProvider;
use App\Services\Scheduling\GenerationRunProgress;
use App\Services\Scheduling\ScheduleGeneration;
use App\Services\Scheduling\WorkloadGenerationOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ScheduleGenerationController
{
    #[QueryParameter('page', type: 'int')]
    public function index(AcademicTerm $academicTerm): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_GENERATION_RUN);

        GenerationRunProgress::expire($academicTerm->id);

        return response()->json(DB::table('schedule_generation_runs')->where('academic_term_id', $academicTerm->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(15, [
                'id', 'status', 'schedule_version_id', 'error', 'created_at', 'updated_at',
            ]));
    }

    public function preflight(CheckScheduleGenerationRequest $request, AcademicTerm $academicTerm, ScheduleGeneration $generation): JsonResponse
    {
        $input = $generation->inputs($academicTerm->id, $request->validated('section_ids'), $request->boolean('all_types'),
            $request->safe()->only(['move_research', 'move_other']));

        return response()->json([
            'issues' => $generation->inputIssues($input),
            'presets' => WorkloadGenerationOptions::presets(),
            'providers' => array_map(static fn (GenerationProvider $provider): array => [
                'id' => $provider->value,
                'label' => $provider->label(),
                'configured' => $provider->isConfigured(),
                'unavailable_reason' => $provider->unavailableReason(),
            ], GenerationProvider::cases()),
            'offerings' => count($input['offerings']),
            'faculty' => count($input['faculty']),
            'rooms' => count($input['rooms']),
        ]);
    }

    public function store(StartScheduleGenerationRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        $selected = $request->validated('provider');
        $provider = $selected === null ? GenerationProvider::OpenAi : GenerationProvider::from($selected);
        $settings = [...$request->safe()->except(['request_key', 'api_key', 'deepseek_key_id', 'all_types', 'move_research', 'move_other']), 'provider' => $provider->value];

        $id = DB::transaction(function () use ($request, $academicTerm, $provider, $selected, $settings): string {
            $actor = $request->user()->id;
            $term = AcademicTerm::query()->lockForUpdate()->findOrFail($academicTerm->id);
            // Serialize idempotency keys even when a single user starts jobs across terms.
            DB::table('users')->where('id', $actor)->lockForUpdate()->first();
            $existing = DB::table('schedule_generation_runs')->where('requested_by', $actor)
                ->where('request_key', $request->validated('request_key'))->first();
            if ($existing !== null) {
                abort_unless($existing->academic_term_id === $term->id, 409, 'This request key belongs to another term.');

                $previous = json_decode($existing->settings, true, flags: JSON_THROW_ON_ERROR);
                abort_if($selected !== null && ($previous['provider'] ?? 'openai') !== $selected,
                    409, 'This request key was already used with a different generation provider.');

                abort_if(($previous['options'] ?? []) !== ($settings['options'] ?? []),
                    409, 'This request key was already used with different generation settings.');

                return $existing->id;
            }

            // Legacy clients that omit the option retain the existing OpenAI behavior.
            if ($selected !== null && ($reason = $provider->unavailableReason()) !== null) {
                throw ValidationException::withMessages(['provider' => $reason]);
            }

            GenerationRunProgress::expire($term->id);

            if (DB::table('schedule_generation_runs')->where('academic_term_id', $term->id)
                ->whereIn('status', ['queued', 'running'])->exists()) {
                throw ValidationException::withMessages(['generation' => 'A generation run is already active for this term.']);
            }

            $id = (string) Str::uuid();
            $apiKey = $request->validated('api_key');
            if ($request->validated('deepseek_key_id') !== null) {
                $encrypted = DB::table('deepseek_keys')->where('user_id', $actor)
                    ->where('id', $request->validated('deepseek_key_id'))->value('encrypted_key');
                if ($encrypted === null) {
                    throw ValidationException::withMessages(['deepseek_key_id' => 'Select a saved DeepSeek key from your collection.']);
                }
                try {
                    $apiKey = \Illuminate\Support\Facades\Crypt::decryptString($encrypted);
                } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                    throw ValidationException::withMessages(['deepseek_key_id' => 'Replace this saved key before using it again.']);
                }
            }
            $job = new GenerateSchedule($id, $provider, $apiKey);
            $version = ScheduleVersions::draft($term, $actor);
            DB::table('schedule_generation_runs')->insert([
                'id' => $id, 'academic_term_id' => $term->id, 'schedule_version_id' => $version,
                'requested_by' => $actor, 'request_key' => $request->validated('request_key'), 'status' => 'queued',
                'settings' => json_encode($settings, JSON_THROW_ON_ERROR),
                'activity' => GenerationRunProgress::encode([
                    GenerationRunProgress::event('queued', 'Run accepted. Waiting for a queue worker.'),
                ]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            AuditLog::record('schedule_generation.requested', 'schedule_generation_run', $id, new: $settings, context: [
                'schedule_version_id' => $version,
            ], termId: $term->id);
            DB::afterCommit(function () use ($id, $job): void {
                try {
                    Bus::dispatch($job);
                } catch (Throwable) {
                    GenerationRunProgress::fail($id, 'Generation could not be sent to the queue.');
                }
            });

            return $id;
        }, 2);

        return response()->json(['id' => $id], 202);
    }

    public function show(AcademicTerm $academicTerm, string $run): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_GENERATION_RUN);
        GenerationRunProgress::expire($academicTerm->id, $run);
        $entry = DB::table('schedule_generation_runs')->where('academic_term_id', $academicTerm->id)
            ->where('id', $run)->first();
        abort_if($entry === null, 404);
        $entry->result = $entry->result === null ? null : json_decode($entry->result, true, flags: JSON_THROW_ON_ERROR);
        $entry->settings = json_decode($entry->settings, true, flags: JSON_THROW_ON_ERROR);
        $entry->activity = json_decode($entry->activity ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        unset($entry->request_key);

        return response()->json($entry);
    }
}
