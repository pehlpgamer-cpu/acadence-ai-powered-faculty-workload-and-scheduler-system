<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Exceptions\GenerationFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

final class OpenAiScheduleProvider implements ScheduleProvider
{
    public function propose(array $input): array
    {
        $key = config('services.schedule_generation.key');
        $model = config('services.schedule_generation.model');
        if (! is_string($key) || $key === '' || ! is_string($model) || $model === '') {
            throw new GenerationFailed('Configure the scheduling provider API key and model.');
        }

        try {
            $response = Http::withToken($key)->acceptJson()->connectTimeout(10)->timeout(25)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => $model,
                    'store' => false,
                    'instructions' => ScheduleCandidate::INSTRUCTIONS,
                    'input' => json_encode($input, JSON_THROW_ON_ERROR),
                    'text' => ['format' => [
                        'type' => 'json_schema', 'name' => 'schedule_candidate', 'strict' => true,
                        'schema' => ScheduleCandidate::schema(),
                    ]],
                ]);
        } catch (ConnectionException) {
            throw new GenerationFailed('The scheduling provider timed out or could not be reached.');
        }

        if ($response->status() === 429) {
            throw new GenerationFailed('The scheduling provider rate limit was reached.');
        }
        if (! $response->successful() || $response->json('status') !== 'completed') {
            throw new GenerationFailed('The scheduling provider did not complete the request.');
        }

        foreach ($response->json('output', []) as $item) {
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? '') === 'output_text') {
                    try {
                        $candidate = json_decode($part['text'], true, flags: JSON_THROW_ON_ERROR);
                        if (is_array($candidate)) {
                            return $candidate;
                        }
                    } catch (JsonException) {
                        throw new GenerationFailed('The scheduling provider returned malformed JSON.');
                    }
                }
            }
        }

        throw new GenerationFailed('The scheduling provider did not return a candidate.');
    }
}
