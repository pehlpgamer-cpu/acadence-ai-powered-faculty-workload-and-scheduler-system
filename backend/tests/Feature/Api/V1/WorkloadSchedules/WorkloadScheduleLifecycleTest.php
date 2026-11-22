<?php

declare(strict_types=1);

use App\Const\RoleRecords;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(RolePermissionSeeder::class);

    $registrar = User::factory()->create();
    $registrar->assignRole(RoleRecords::ROLES['registrar']['name']);
    Sanctum::actingAs($registrar);

    $this->faculty = User::factory()->create();
    $this->workloadType = WorkloadType::factory()->create();
    $this->term = AcademicTerm::factory()->create();
});

function schedulePayload(array $overrides = []): array
{
    return [
        'academic_term_id' => test()->term->id,
        'is_on_site' => false,
        'time_start' => '08:00',
        'time_end' => '09:30',
        'day' => 'mon',
        'workload_type_id' => test()->workloadType->id,
        'faculty_id' => test()->faculty->id,
        'course_offering_id' => null,
        'room_id' => null,
        ...$overrides,
    ];
}

test('a workload entry completes create, read, patch, put, delete and restore', function (): void {
    $this->postJson('/api/v1/workload-schedules/preview', schedulePayload())
        ->assertOk()->assertJsonPath('teaching', null);
    $this->assertDatabaseCount('workload_schedules', 0);

    $id = $this->postJson('/api/v1/workload-schedules', schedulePayload(['is_locked' => true]))
        ->assertCreated()
        ->assertJsonPath('data.attributes.faculty_id', $this->faculty->id)
        ->assertJsonPath('data.attributes.is_locked', true)
        ->json('data.id');

    $this->getJson("/api/v1/workload-schedules/{$id}")
        ->assertOk()
        ->assertJsonPath('data.attributes.day', 'mon');

    $this->postJson("/api/v1/workload-schedules/{$id}/preview", ['time_end' => '10:00'])->assertOk();
    $this->assertDatabaseHas('workload_schedules', ['id' => $id, 'time_end' => '09:30:00']);
    $this->patchJson("/api/v1/workload-schedules/{$id}", ['time_end' => '10:00'])->assertOk();
    $this->assertDatabaseHas('workload_schedules', ['id' => $id, 'time_start' => '08:00:00', 'time_end' => '10:00:00']);

    $this->putJson("/api/v1/workload-schedules/{$id}", schedulePayload(['day' => 'tue']))->assertOk();
    $this->assertDatabaseHas('workload_schedules', ['id' => $id, 'day' => 'tue']);

    $this->getJson("/api/v1/workload-schedules?filter[academic_term_id]={$this->term->id}&filter[faculty_id]={$this->faculty->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->deleteJson("/api/v1/workload-schedules/{$id}")->assertOk();
    $this->assertSoftDeleted('workload_schedules', ['id' => $id]);
    $this->postJson("/api/v1/workload-schedules/{$id}/restore")->assertNoContent();
    $this->assertNotSoftDeleted('workload_schedules', ['id' => $id]);
});

test('create rejects old and unknown field names', function (): void {
    $this->postJson('/api/v1/workload-schedules', [
        ...schedulePayload(),
        'time_start' => null,
        'time_end' => null,
        'start' => '08:00',
        'end' => '09:00',
    ])->assertUnprocessable()->assertJsonValidationErrors(['time_start', 'time_end']);
});

test('faculty_id must be an existing integer user id', function (mixed $facultyId): void {
    $this->postJson('/api/v1/workload-schedules', schedulePayload(['faculty_id' => $facultyId]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('faculty_id');
})->with([
    'uuid' => ['550e8400-e29b-41d4-a716-446655440000'],
    'missing user' => [999_999],
]);

test('end time must be after start time', function (): void {
    $this->postJson('/api/v1/workload-schedules', schedulePayload(['time_end' => '08:00']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('time_end');
});

test('patching only one time still compares against the stored time', function (): void {
    $schedule = WorkloadSchedule::factory()->create([
        'time_start' => '10:00:00',
        'time_end' => '11:00:00',
        'academic_term_id' => $this->term->id,
        'faculty_id' => $this->faculty->id,
        'workload_type_id' => $this->workloadType->id,
    ]);

    $this->patchJson("/api/v1/workload-schedules/{$schedule->id}", ['time_end' => '09:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('time_end');

    $this->assertDatabaseHas('workload_schedules', ['id' => $schedule->id, 'time_end' => '11:00:00']);
});
