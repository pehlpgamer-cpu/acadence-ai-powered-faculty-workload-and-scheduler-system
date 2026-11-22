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
                    'instructions' => 'Propose weekly scheduling placements using only the supplied record IDs. '
                        .'Meet required offering minutes, preserve locked and out-of-scope entries, and avoid all overlaps. '
                        .'Honor faculty eligibility, room eligibility, room type, capacity and availability. '
                        .'Keep each recorded research block duration and its associated faculty and activity. '
                        .'When move_research_blocks is false, treat existing research blocks as fixed and return an empty research array. '
                        .'Unscheduled research credit stays unscheduled. Treat workload limits as preferences. '
                        .'Report constraints that prevent a complete timetable in unresolved.',
                    'input' => json_encode($input, JSON_THROW_ON_ERROR),
                    'text' => ['format' => [
                        'type' => 'json_schema', 'name' => 'schedule_candidate', 'strict' => true,
                        'schema' => self::schema(),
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

    private static function schema(): array
    {
        $time = [
            'day' => ['type' => 'string', 'enum' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']],
            'time_start' => ['type' => 'string'],
            'time_end' => ['type' => 'string'],
        ];

        return self::object([
            'teaching' => ['type' => 'array', 'items' => self::object([
                'course_offering_id' => ['type' => 'string'],
                'faculty_id' => ['type' => 'integer'],
                'room_id' => ['type' => ['string', 'null']],
                ...$time,
            ])],
            'research' => ['type' => 'array', 'items' => self::object([
                'research_block_id' => ['type' => 'integer'],
                ...$time,
            ])],
            'unresolved' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]);
    }

    private static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => $properties,
            'required' => array_keys($properties),
        ];
    }
}
