<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Exceptions\GenerationFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

final class DeepSeekScheduleProvider implements ScheduleProvider
{
    public const REQUEST_TIMEOUT = 60;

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
                    'max_tokens' => 16384,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => ScheduleCandidate::INSTRUCTIONS
                            .' Use zero-padded 24-hour times HH:MM, such as 08:30. Do not include seconds.'
                            .' Return one JSON object with teaching, research, and unresolved arrays, even when a list is empty.'
                            .' Example JSON shape only; replace example identifiers and times with the real placements: '
                            .'{"teaching":[{"course_offering_id":"00000000-0000-4000-8000-000000000001","faculty_id":1,"room_id":null,"day":"mon","time_start":"08:30","time_end":"10:00"}],'
                            .'"research":[{"research_block_id":2,"day":"wed","time_start":"13:00","time_end":"14:00"}],"unresolved":[]}.'
                            .' Return compact JSON matching this schema: '
                            .json_encode(ScheduleCandidate::schema(), JSON_THROW_ON_ERROR)],
                        ['role' => 'user', 'content' => json_encode($input, JSON_THROW_ON_ERROR)],
                    ],
                ]);

            if ($response->status() === 401 || $response->status() === 403) {
                throw new GenerationFailed('DeepSeek rejected the API key. Start a new run with a valid key.');
            }
            if ($response->status() === 402) {
                throw new GenerationFailed('DeepSeek reported insufficient account balance.');
            }
            if ($response->status() === 429) {
                throw new GenerationFailed('DeepSeek rate limited the request. Try again later.');
            }

            if (! $response->successful()) {
                throw new GenerationFailed("DeepSeek rejected the request (HTTP {$response->status()}). Check the configured model or try again later.");
            }

            $finishReason = $response->json('choices.0.finish_reason');
            if ($finishReason === 'length') {
                throw new GenerationFailed('DeepSeek reached the output limit before finishing the workload JSON. Try fewer sections per run.');
            }
            if ($finishReason === 'content_filter') {
                throw new GenerationFailed('DeepSeek filtered the workload response. Review the inputs and try again.');
            }
            if ($finishReason !== 'stop') {
                throw new GenerationFailed('DeepSeek did not finish the workload response.');
            }

            $content = $response->json('choices.0.message.content');
            if (! is_string($content) || trim($content) === '') {
                throw new GenerationFailed('DeepSeek returned blank workload JSON. If the retry also fails, try fewer sections per run.');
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
