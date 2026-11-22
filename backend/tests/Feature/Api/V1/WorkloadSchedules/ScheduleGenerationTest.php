<?php

declare(strict_types=1);

use App\Models\CourseOffering;
use App\Models\User;
use App\Services\Scheduling\GenerationFailed;
use App\Services\Scheduling\OpenAiScheduleProvider;
use App\Services\Scheduling\ScheduleGeneration;
use App\Services\Scheduling\ScheduleProvider;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;

test('the generation service gives providers record IDs and validates candidates', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $offering = CourseOffering::factory()->create();
    $faculty = User::factory()->create()->assignRole('professor');
    $candidate = [
        'teaching' => [[
            'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id, 'room_id' => null,
            'day' => 'mon', 'time_start' => '08:00', 'time_end' => '09:00',
        ]],
        'research' => [],
        'unresolved' => [],
    ];
    $provider = Mockery::mock(ScheduleProvider::class);
    $provider->shouldReceive('propose')->once()->with(Mockery::on(function (array $input) use ($offering, $faculty): bool {
        return $input['offerings'][0]['id'] === $offering->id
            && $input['faculty'] === [['id' => $faculty->id, 'workload_targets' => null]];
    }))->andReturn($candidate);
    $service = new ScheduleGeneration($provider);

    expect($service->propose($service->inputs($offering->academic_term_id)))->toEqual($candidate);

    $provider->shouldReceive('propose')->once()->with([])->andReturn([
        ...$candidate, 'teaching' => [[...$candidate['teaching'][0], 'time_end' => '07:00']],
    ]);
    expect(fn () => $service->propose([]))->toThrow(GenerationFailed::class);
});

test('the provider requests a strict response schema and handles rate limits', function (): void {
    config(['services.schedule_generation.key' => 'fake-key', 'services.schedule_generation.model' => 'fixture-model']);
    Http::preventStrayRequests();
    Http::fake(['https://api.openai.com/v1/responses' => Http::sequence()->push([
        'status' => 'completed',
        'output' => [['content' => [['type' => 'output_text', 'text' => '{"teaching":[],"research":[],"unresolved":[]}']]]],
    ])->pushStatus(429)]);

    $provider = new OpenAiScheduleProvider();
    expect($provider->propose([]))->toBe(['teaching' => [], 'research' => [], 'unresolved' => []]);
    Http::assertSent(fn ($request) => $request['text']['format']['strict'] === true && $request['store'] === false);
    expect(fn () => $provider->propose([]))->toThrow(GenerationFailed::class, 'rate limit');
});
