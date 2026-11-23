<?php

declare(strict_types=1);

use App\Exceptions\GenerationFailed;
use App\Services\Scheduling\DeepSeekScheduleProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('incomplete DeepSeek responses report actionable causes without exposing response data', function (int $status, array $body, string $message) {
    Http::preventStrayRequests();
    Http::fake(['https://api.deepseek.com/chat/completions' => Http::response($body, $status)]);

    expect(fn () => (new DeepSeekScheduleProvider('test-key'))->propose([]))
        ->toThrow(GenerationFailed::class, $message);
})->with([
    'blank JSON' => [200, ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => '  ']]]], 'returned blank workload JSON'],
    'output limit' => [200, ['choices' => [['finish_reason' => 'length', 'message' => ['content' => '{"teaching":[']]]], 'reached the output limit'],
    'bad request' => [400, ['error' => ['message' => 'Untrusted provider response']], 'rejected the request (HTTP 400)'],
]);
