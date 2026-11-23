<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Enums\GenerationProvider;
use App\Exceptions\GenerationFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

final class OllamaScheduleProvider implements ScheduleProvider
{
    public const REQUEST_TIMEOUT = 90;

    public function propose(array $input): array
    {
        if (! GenerationProvider::Ollama->isConfigured()) {
            throw new GenerationFailed('Configure the Ollama URL and model before generating a schedule.');
        }

        $url = rtrim(config('services.schedule_generation.ollama_url'), '/');

        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(self::REQUEST_TIMEOUT)
                ->post($url.'/api/chat', [
                    'model' => config('services.schedule_generation.ollama_model'),
                    'stream' => false,
                    'format' => ScheduleCandidate::schema(),
                    'options' => ['temperature' => 0],
                    'messages' => [
                        ['role' => 'system', 'content' => ScheduleCandidate::INSTRUCTIONS],
                        ['role' => 'user', 'content' => json_encode($input, JSON_THROW_ON_ERROR)],
                    ],
                ]);

            if (in_array($response->status(), [429, 503], true)) {
                throw new GenerationFailed('Ollama is busy or unavailable. Try again later.');
            }

            $content = $response->json('message.content');
            if (! $response->successful() || $response->json('done') !== true
                || $response->json('done_reason') === 'length' || ! is_string($content)) {
                throw new GenerationFailed('Ollama did not return a complete schedule candidate. Check the installed model and try a smaller scheduling scope.');
            }

            $candidate = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (ConnectionException) {
            throw new GenerationFailed('Ollama timed out or could not be reached.');
        } catch (JsonException) {
            throw new GenerationFailed('The Ollama scheduling request or response contained invalid JSON.');
        }

        if (! is_array($candidate) || array_is_list($candidate)) {
            throw new GenerationFailed('Ollama did not return a schedule object.');
        }

        return $candidate;
    }
}
