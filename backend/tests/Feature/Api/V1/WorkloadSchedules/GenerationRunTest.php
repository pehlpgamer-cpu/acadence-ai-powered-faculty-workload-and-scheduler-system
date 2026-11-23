<?php

declare(strict_types=1);

use App\Exceptions\GenerationFailed;
use App\Jobs\GenerateSchedule;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use App\Services\Scheduling\ScheduleProvider;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('queued generation retries invalid candidates and preserves locked entries and overload warnings', function (string $mode, bool $succeeds, bool $repair = false): void {
    $this->seed(RolePermissionSeeder::class);
    Queue::fake();
    $registrar = User::factory()->create()->assignRole('registrar');
    $faculty = User::factory()->create()->assignRole('professor');
    $course = Course::factory()->create(['lecture_minutes' => 120, 'laboratory_minutes' => 0]);
    $offering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $workloadType = WorkloadType::factory()->create();
    $designation = FacultyDesignation::factory()->create();
    $term = "/api/v1/academic-terms/{$offering->academic_term_id}";
    $profile = "$term/faculty/{$faculty->id}";
    Sanctum::actingAs($registrar);

    $this->putJson("$profile/designation", ['faculty_designation_id' => $designation->id])->assertNoContent();
    $this->putJson("$term/workload-policies/{$designation->id}", [
        'teaching_limit' => 1, 'research_limit' => 0, 'teaching_unit' => 'credits',
        'research_unit' => 'credits', 'credit_conversion_rules' => null, 'teaching_per_scheduled_hour' => 1,
    ])->assertCreated();
    $locked = WorkloadSchedule::factory()->create([
        'academic_term_id' => $offering->academic_term_id,
        'course_id' => $offering->course_id, 'course_offering_id' => $offering->id,
        'workload_type_id' => $workloadType->id, 'faculty_id' => $faculty->id,
        'is_on_site' => false, 'is_locked' => true, 'day' => 'mon',
        'time_start' => '08:00:00', 'time_end' => '09:00:00',
    ]);

    $settings = ['request_key' => (string) Str::uuid(), 'workload_type_id' => $workloadType->id];
    $this->getJson("$term/generation-preflight?section_ids[]={$offering->college_section_id}")
        ->assertOk()->assertJsonPath('offerings', 1)->assertJsonPath('issues', []);
    $url = "$term/generation-runs";
    if ($mode === 'ollama') {
        $this->postJson($url, [...$settings, 'provider' => 'other'])->assertUnprocessable()->assertJsonValidationErrors('provider');
        $this->postJson($url, [...$settings, 'provider' => 'ollama'])->assertUnprocessable()->assertJsonValidationErrors('provider');
        config(['services.schedule_generation.ollama_model' => 'test-local-model']);
        $settings['provider'] = 'ollama';
        $this->getJson("$term/generation-preflight")->assertOk()->assertJsonFragment([
            'id' => 'ollama', 'label' => 'Local LLM (Ollama)', 'configured' => true,
        ]);
    }

    if ($mode === 'deepseek') {
        $settings['provider'] = 'deepseek';
        $this->postJson($url, $settings)->assertUnprocessable()->assertJsonValidationErrors('api_key');
        $settings['api_key'] = 'test-deepseek-key';
        config(['app.key' => null]);
        $this->getJson("$term/generation-preflight")->assertOk()
            ->assertJsonFragment(['id' => 'deepseek', 'configured' => false])
            ->assertSee('Laravel APP_KEY');
        $this->postJson($url, $settings)->assertUnprocessable()->assertJsonValidationErrors('provider')
            ->assertSee('Laravel APP_KEY');
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'services.schedule_generation.deepseek_model' => 'deepseek-flash',
        ]);
        $this->getJson("$term/generation-preflight")->assertOk()->assertJsonFragment([
            'id' => 'deepseek', 'label' => 'AI API (DeepSeek)', 'configured' => true,
        ])->assertDontSee('test-deepseek-key');
    }

    $id = $this->postJson($url, $settings)->assertAccepted()->json('id');
    $this->postJson($url, $settings)->assertAccepted()->assertJsonPath('id', $id);
    $this->getJson("$url/$id")->assertOk()->assertJsonPath('status', 'queued')->assertJsonPath('settings.provider', $mode)->assertJsonMissingPath('settings.api_key')->assertJsonPath('activity.0.stage', 'queued');
    Queue::assertPushed(GenerateSchedule::class, 1);

    $entry = [
        'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id, 'room_id' => null,
        'day' => 'mon', 'time_start' => '09:00', 'time_end' => '10:00',
    ];
    $conflicting = [...$entry, 'time_start' => '08:30', 'time_end' => '09:30'];
    if (! $succeeds) {
        DB::table('scheduling_windows')->insert([
            'academic_term_id' => $offering->academic_term_id, 'kind' => 'operating',
            'day' => 'mon', 'time_start' => '08:00:00', 'time_end' => '09:00:00',
        ]);
        $original = WorkloadSchedule::factory()->create([
            'academic_term_id' => $offering->academic_term_id,
            'course_id' => $offering->course_id, 'course_offering_id' => $offering->id,
            'workload_type_id' => $workloadType->id, 'faculty_id' => $faculty->id,
            'is_on_site' => false, 'is_locked' => false, 'day' => 'mon', 'room_id' => null,
            'time_start' => '09:00:00', 'time_end' => '10:00:00',
        ]);
    }

    if ($mode === 'ollama') {
        $urlToOllama = 'http://127.0.0.1:11434/api/chat';
        Http::preventStrayRequests();
        Http::fake([$urlToOllama => Http::sequence()
            ->push(['done' => true, 'message' => ['content' => json_encode([
                'teaching' => [$conflicting], 'research' => [], 'unresolved' => [],
            ], JSON_THROW_ON_ERROR)]])
            ->push(['done' => true, 'message' => ['content' => json_encode([
                'teaching' => [$entry], 'research' => [], 'unresolved' => [],
            ], JSON_THROW_ON_ERROR)]])]);
    } elseif ($mode === 'deepseek') {
        $endpoint = 'https://api.deepseek.com/chat/completions';
        $completion = fn (array $placement) => ['choices' => [[
            'finish_reason' => 'stop',
            'message' => ['content' => json_encode([
                'teaching' => [$placement], 'research' => [], 'unresolved' => [],
            ], JSON_THROW_ON_ERROR)],
        ]]];
        Http::preventStrayRequests();
        Http::fake([$endpoint => Http::sequence()
            ->push($completion($conflicting))
            ->push($completion([...$entry, 'time_start' => '9:00:00', 'time_end' => '10:00:00']))]);
    } else {
        $provider = Mockery::mock(ScheduleProvider::class);
        $provider->shouldReceive('propose')->once()->with(Mockery::on(fn (array $input) => $input['previous_errors'] === []))
            ->andReturnUsing(function () use ($url, $id, $conflicting) {
                $this->getJson("$url/$id")->assertOk()->assertJsonPath('status', 'running')
                    ->assertJsonPath('activity.3.stage', 'requesting');
                return ['teaching' => [$conflicting], 'research' => [], 'unresolved' => []];
            });
        $provider->shouldReceive('propose')->once()->with(Mockery::on(fn (array $input) => $input['previous_errors'] !== []))
            ->andReturn(['teaching' => [$succeeds && ! $repair ? $entry : $conflicting], 'research' => [], 'unresolved' => []]);
        app()->instance(ScheduleProvider::class, $provider);
    }
    $job = Queue::pushed(GenerateSchedule::class)->first();
    $payload = serialize($job);
    expect($payload)->not->toContain('test-deepseek-key');
    app()->call([unserialize($payload), 'handle']);

    if ($mode === 'ollama') {
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === $urlToOllama
            && ! $request->hasHeader('Authorization')
            && $request['model'] === 'test-local-model'
            && $request['format']['required'] === ['teaching', 'research', 'unresolved']);
    }

    if ($mode === 'deepseek') {
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === $endpoint
            && $request->hasHeader('Authorization', 'Bearer test-deepseek-key')
            && $request['model'] === 'deepseek-flash'
            && $request['max_tokens'] === 16384
            && str_contains($request['messages'][0]['content'], 'HH:MM')
            && $request['response_format'] === ['type' => 'json_object']
            && json_decode($request['messages'][1]['content'], true)['previous_errors'] !== []);
    }

    $response = $this->getJson("$url/$id")->assertOk()
        ->assertJsonPath('activity.4.counts.proposed_teaching', 1)
        ->assertJsonPath('activity.5.stage', 'rejected')
        ->assertJsonPath('activity.5.attempt', 1)
        ->assertSee('already has a session')
        ->assertDontSee('test-deepseek-key');
    if ($succeeds) {
        $response->assertJsonPath('status', 'completed')
            ->assertJsonPath($repair ? 'activity.10.stage' : 'activity.8.stage', 'completed')
            ->assertJsonPath('result.statistics.placed_minutes', 120)
            ->assertJsonPath('result.statistics.retained_entries', 1)
            ->assertJsonPath('result.statistics.faculty_over_limit', 1)
            ->assertJsonPath('result.warnings.0.teaching_assessment.excess', '1.00');
    } else {
        $response->assertJsonPath('status', 'failed')
            ->assertJsonPath('activity.9.stage', 'planning')
            ->assertJsonPath('activity.10.stage', 'failed')
            ->assertJsonPath('result', null);
        $this->assertNotSoftDeleted($original);
    }
    $this->assertNotSoftDeleted($locked);
    $this->assertDatabaseCount('workload_schedules', 2);
    $this->assertDatabaseHas('schedule_versions', ['academic_term_id' => $offering->academic_term_id, 'status' => 'draft']);
})->with([
    'OpenAI' => ['openai', true],
    'Ollama' => ['ollama', true],
    'DeepSeek' => ['deepseek', true],
    'both attempts conflict with no feasible placement' => ['openai', false],
    'backend repair after two conflicting proposals' => ['openai', true, true],
]);

test('an unclaimed generation run expires and reports that the queue stopped responding', function (): void {
    $this->seed(RolePermissionSeeder::class);
    Queue::fake();
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $term = CourseOffering::factory()->create()->academic_term_id;
    $url = "/api/v1/academic-terms/$term/generation-runs";
    $id = $this->postJson($url, [
        'request_key' => (string) Str::uuid(), 'workload_type_id' => WorkloadType::factory()->create()->id,
    ])->assertAccepted()->json('id');

    $this->travel(16)->minutes();
    $this->getJson("$url/$id")->assertOk()->assertJsonPath('status', 'failed')
        ->assertJsonPath('activity.1.stage', 'failed')->assertSee('queue stopped reporting progress');

    app()->call([Queue::pushed(GenerateSchedule::class)->first(), 'handle']);
    $this->getJson("$url/$id")->assertOk()->assertJsonCount(2, 'activity');
});


test('generation stops if a workload entry changes type while the provider is running', function (): void {
    $this->seed(RolePermissionSeeder::class);
    Queue::fake();
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));

    $faculty = User::factory()->create()->assignRole('professor');
    $course = Course::factory()->create(['lecture_minutes' => 60, 'laboratory_minutes' => 0]);
    $offering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $entry = WorkloadSchedule::factory()->create([
        'academic_term_id' => $offering->academic_term_id, 'course_id' => $course->id,
        'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id,
        'is_on_site' => false, 'is_locked' => false, 'room_id' => null,
        'day' => 'mon', 'time_start' => '08:00:00', 'time_end' => '09:00:00',
    ]);
    $newType = WorkloadType::factory()->create();
    $url = "/api/v1/academic-terms/{$offering->academic_term_id}/generation-runs";
    $id = $this->postJson($url, [
        'request_key' => (string) Str::uuid(), 'workload_type_id' => $entry->workload_type_id,
    ])->assertAccepted()->json('id');

    $provider = Mockery::mock(ScheduleProvider::class);
    $provider->shouldReceive('propose')->once()->andReturnUsing(function () use ($entry, $newType, $offering, $faculty) {
        $entry->update(['workload_type_id' => $newType->id]);

        return ['teaching' => [[
            'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id, 'room_id' => null,
            'day' => 'mon', 'time_start' => '08:00', 'time_end' => '09:00',
        ]], 'research' => [], 'unresolved' => []];
    });
    app()->instance(ScheduleProvider::class, $provider);
    app()->call([Queue::pushed(GenerateSchedule::class)->first(), 'handle']);

    $this->getJson("$url/$id")->assertOk()->assertJsonPath('status', 'failed')
        ->assertSee('Scheduling inputs changed')->assertJsonCount(7, 'activity');
    $this->assertNotSoftDeleted($entry);
    $this->assertDatabaseHas('workload_schedules', ['id' => $entry->id, 'workload_type_id' => $newType->id]);
});

test('preflight identifies an offering with too many locked minutes before calling the provider', function (): void {
    $this->seed(RolePermissionSeeder::class);
    Queue::fake();
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));

    $faculty = User::factory()->create()->assignRole('professor');
    $course = Course::factory()->create(['lecture_minutes' => 60, 'laboratory_minutes' => 0, 'course_code' => 'LOCKED101']);
    $offering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $locked = WorkloadSchedule::factory()->create([
        'academic_term_id' => $offering->academic_term_id, 'course_id' => $course->id,
        'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id,
        'is_on_site' => false, 'is_locked' => true, 'room_id' => null,
        'day' => 'mon', 'time_start' => '08:00:00', 'time_end' => '09:30:00',
    ]);
    $term = "/api/v1/academic-terms/{$offering->academic_term_id}";
    $this->getJson("$term/generation-preflight")->assertOk()
        ->assertSee('LOCKED101')->assertSee('90 locked minutes but requires 60');

    $id = $this->postJson("$term/generation-runs", [
        'request_key' => (string) Str::uuid(), 'workload_type_id' => $locked->workload_type_id,
    ])->assertAccepted()->json('id');

    $provider = Mockery::mock(ScheduleProvider::class);
    $provider->shouldNotReceive('propose');
    app()->instance(ScheduleProvider::class, $provider);
    app()->call([Queue::pushed(GenerateSchedule::class)->first(), 'handle']);

    $this->getJson("$term/generation-runs/$id")->assertOk()->assertJsonPath('status', 'failed')
        ->assertJsonPath('activity.2.stage', 'inputs_checked')->assertJsonCount(4, 'activity');
    $this->assertNotSoftDeleted($locked);
});

test('all-types generation saves a conflict-free mixed workload even without usable AI preferences', function (bool $providerFails): void {
    $this->seed(RolePermissionSeeder::class);
    Queue::fake();
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $faculty = User::factory()->create()->assignRole('professor');
    $lecture = WorkloadType::factory()->create(['type' => 'lecture']);
    $lab = WorkloadType::factory()->create(['type' => 'laboratory']);
    $consultation = WorkloadType::factory()->create(['type' => 'consultation']);
    $extension = WorkloadType::factory()->create(['type' => 'extension']);
    $labRoom = Room::factory()->create(['room_type_id' => RoomType::factory()->create(['type' => 'laboratory'])->id, 'capacity' => 80]);
    $course = Course::factory()->create(['lecture_minutes' => 60, 'laboratory_minutes' => 90]);
    $offering = CourseOffering::factory()->create(['course_id' => $course->id, 'required_room_type_id' => null]);
    $term = $offering->academic_term_id;
    DB::table('scheduling_windows')->insert([
        'academic_term_id' => $term, 'kind' => 'operating', 'day' => 'tue',
        'time_start' => '07:30:00', 'time_end' => '12:30:00',
    ]);

    $base = ['academic_term_id' => $term, 'faculty_id' => $faculty->id, 'is_on_site' => false, 'room_id' => null];
    $locked = WorkloadSchedule::factory()->create($base + [
        'is_locked' => true, 'day' => 'tue', 'time_start' => '07:30:00', 'time_end' => '08:00:00',
        'course_id' => $course->id, 'course_offering_id' => $offering->id, 'workload_type_id' => $lecture->id,
    ]);
    $movable = collect([$consultation, $extension])->map(fn ($type) => WorkloadSchedule::factory()->create($base + [
        'is_locked' => false, 'day' => 'mon', 'time_start' => '07:30:00', 'time_end' => '08:00:00',
        'course_id' => null, 'course_offering_id' => null, 'workload_type_id' => $type->id,
    ]));
    $activity = DB::table('research_activities')->insertGetId([
        'academic_term_id' => $term, 'faculty_id' => $faculty->id,
        'title' => 'Existing research', 'credited_workload' => 2, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $block = DB::table('research_blocks')->insertGetId([
        'research_activity_id' => $activity, 'day' => 'mon', 'time_start' => '08:00:00', 'time_end' => '08:30:00',
    ]);

    $provider = Mockery::mock(ScheduleProvider::class);
    $proposal = $provider->shouldReceive('propose')->once();
    if ($providerFails) {
        $proposal->andThrow(new GenerationFailed('Provider test returned blank JSON.'));
    } else {
        $proposal->andReturn(['teaching' => [[
            'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id, 'room_id' => null,
            'day' => 'mon', 'time_start' => '07:30', 'time_end' => '12:00',
        ]], 'research' => [], 'unresolved' => []]);
    }
    app()->instance(ScheduleProvider::class, $provider);

    $url = "/api/v1/academic-terms/$term/generation-runs";
    $run = $this->postJson($url, ['request_key' => (string) Str::uuid(), 'workload_type_id' => null])->assertAccepted()->json('id');
    app()->call([Queue::pushed(GenerateSchedule::class)->first(), 'handle']);
    $this->getJson("$url/$run")->assertOk()->assertJsonPath('status', 'completed')
        ->assertJsonPath('result.statistics.placed_minutes', 150)
        ->assertJsonPath('result.statistics.placed_workload', 2)
        ->assertJsonPath('result.statistics.placed_research', 1);

    expect(WorkloadSchedule::query()->where('course_offering_id', $offering->id)->where('workload_type_id', $lecture->id)
        ->get()->sum('duration_minutes'))->toBe(60)
        ->and(WorkloadSchedule::query()->where('course_offering_id', $offering->id)->where('workload_type_id', $lab->id)
            ->where('room_id', $labRoom->id)->get()->sum('duration_minutes'))->toBe(90);
    expect($locked->refresh()->time_start)->toBe('07:30:00');
    foreach ($movable as $entry) {
        expect($entry->refresh()->trashed())->toBeFalse()
            ->and($entry->day)->toBe('tue')
            ->and($entry->duration_minutes)->toBe(30);
    }
    $this->assertDatabaseHas('research_blocks', ['id' => $block, 'day' => 'tue']);
})->with(['provider failure' => [true], 'conflicting AI preference' => [false]]);
