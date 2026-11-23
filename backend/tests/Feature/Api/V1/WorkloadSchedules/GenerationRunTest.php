<?php

declare(strict_types=1);

use App\Jobs\GenerateSchedule;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use App\Services\Scheduling\ScheduleProvider;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('queued generation retries invalid candidates and preserves locked entries and overload warnings', function (string $mode): void {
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

    $id = $this->postJson($url, $settings)->assertAccepted()->json('id');
    $this->postJson($url, $settings)->assertAccepted()->assertJsonPath('id', $id);
    $this->getJson("$url/$id")->assertOk()->assertJsonPath('status', 'queued')->assertJsonPath('settings.provider', $mode);
    Queue::assertPushed(GenerateSchedule::class, 1);

    $entry = [
        'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id, 'room_id' => null,
        'day' => 'mon', 'time_start' => '09:00', 'time_end' => '10:00',
    ];
    if ($mode === 'ollama') {
        $urlToOllama = 'http://127.0.0.1:11434/api/chat';
        Http::preventStrayRequests();
        Http::fake([$urlToOllama => Http::sequence()
            ->push(['done' => true, 'message' => ['content' => json_encode([
                'teaching' => [[...$entry, 'faculty_id' => 999]], 'research' => [], 'unresolved' => [],
            ], JSON_THROW_ON_ERROR)]])
            ->push(['done' => true, 'message' => ['content' => json_encode([
                'teaching' => [$entry], 'research' => [], 'unresolved' => [],
            ], JSON_THROW_ON_ERROR)]])]);
    } else {
        $provider = Mockery::mock(ScheduleProvider::class);
        $provider->shouldReceive('propose')->once()->with(Mockery::on(fn (array $input) => $input['previous_errors'] === []))
            ->andReturn(['teaching' => [[...$entry, 'faculty_id' => 999]], 'research' => [], 'unresolved' => []]);
        $provider->shouldReceive('propose')->once()->with(Mockery::on(fn (array $input) => $input['previous_errors'] !== []))
            ->andReturn(['teaching' => [$entry], 'research' => [], 'unresolved' => []]);
        app()->instance(ScheduleProvider::class, $provider);
    }
    app()->call([(new GenerateSchedule($id)), 'handle']);

    if ($mode === 'ollama') {
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === $urlToOllama
            && ! $request->hasHeader('Authorization')
            && $request['model'] === 'test-local-model'
            && $request['format']['required'] === ['teaching', 'research', 'unresolved']);
    }

    $this->getJson("$url/$id")->assertOk()->assertJsonPath('status', 'completed')
        ->assertJsonPath('result.warnings.0.teaching_assessment.excess', '1.00');
    $this->assertNotSoftDeleted($locked);
    $this->assertDatabaseCount('workload_schedules', 2);
    $this->assertDatabaseHas('schedule_versions', ['academic_term_id' => $offering->academic_term_id, 'status' => 'draft']);
})->with(['openai', 'ollama']);
