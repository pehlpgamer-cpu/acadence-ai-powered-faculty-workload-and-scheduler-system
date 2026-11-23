<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Exceptions\GenerationFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

final class DeepSeekScheduleProvider implements ScheduleProvider
{
    public const REQUEST_TIMEOUT = 45;

    public function __construct(#[\SensitiveParameter] private readonly string $apiKey) {}

    public function propose(array $input): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()->connectTimeout(5)->timeout(self::REQUEST_TIMEOUT)
                ->post('https://api.deepseek.com/chat/completions', [
                    'model' => config('services.schedule_generation.deepseek_model'),
                    'stream' => false,
                    'thinking' => ['type' => 'disabled'],
                    'temperature' => 0,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => ScheduleCandidate::INSTRUCTIONS
                            .' Return only a JSON object matching this JSON schema: '
                            .json_encode(ScheduleCandidate::schema(), JSON_THROW_ON_ERROR)],
                        ['role' => 'user', 'content' => json_encode($input, JSON_THROW_ON_ERROR)],
                    ],
                ]);

            if ($response->status() === 401 || $response->status() === 403) {
                throw new GenerationFailed('DeepSeek rejected the API credentials. Check the server configuration.');
            }
            if ($response->status() === 402) {
                throw new GenerationFailed('DeepSeek reported insufficient account balance.');
            }
            if ($response->status() === 429) {
                throw new GenerationFailed('DeepSeek rate limited the request. Try again later.');
            }

            $content = $response->json('choices.0.message.content');
            if (! $response->successful() || $response->json('choices.0.finish_reason') !== 'stop'
                || ! is_string($content) || trim($content) === '') {
                throw new GenerationFailed('DeepSeek did not return a complete workload candidate. Check the model or try a smaller scope.');
            }

            $candidate = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (ConnectionException) {
            throw new GenerationFailed('DeepSeek timed out or could not be reached.');
        } catch (JsonException) {
            throw new GenerationFailed('The DeepSeek request or response contained invalid JSON.');
        }

        if (! is_array($candidate) || array_is_list($candidate)) {
            throw new GenerationFailed('DeepSeek did not return a workload object.');
        }

        return $candidate;
    }
}
