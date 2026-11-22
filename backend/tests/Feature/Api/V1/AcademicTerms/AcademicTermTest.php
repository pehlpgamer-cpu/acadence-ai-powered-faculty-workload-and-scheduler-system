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

beforeEach(fn () => seed(RolePermissionSeeder::class));

function signInAs(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleRecords::ROLES[$role]['name']);
    Sanctum::actingAs($user);

    return $user;
}

function termPayload(array $overrides = []): array
{
    return [
        'academic_year' => '2026-2027',
        'semester' => 1,
        'start_date' => '2026-08-10',
        'end_date' => '2026-12-18',
        ...$overrides,
    ];
}

describe('term management', function (): void {
    test('registrar creates an active term', function (): void {
        signInAs('registrar');

        $this->postJson('/api/v1/academic-terms', termPayload())
            ->assertCreated()
            ->assertJsonPath('data.attributes.academic_year', '2026-2027')
            ->assertJsonPath('data.attributes.semester', 1)
            ->assertJsonPath('data.attributes.status', 'active');
    });

    test('status cannot be set through create', function (): void {
        signInAs('registrar');

        $this->postJson('/api/v1/academic-terms', termPayload(['status' => 'archived']))
            ->assertCreated()
            ->assertJsonPath('data.attributes.status', 'active');
    });

    test('rejects invalid terms', function (array $overrides, string $field): void {
        signInAs('registrar');

        $this->postJson('/api/v1/academic-terms', termPayload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    })->with([
        'bad year format' => [['academic_year' => '2026/27'], 'academic_year'],
        'non-consecutive years' => [['academic_year' => '2026-2028'], 'academic_year'],
        'unknown semester' => [['semester' => 4], 'semester'],
        'end before start' => [['end_date' => '2026-08-01'], 'end_date'],
    ]);

    test('rejects a duplicate semester in the same year', function (): void {
        signInAs('registrar');
        AcademicTerm::factory()->create(['academic_year' => '2026-2027', 'semester' => 1]);

        $this->postJson('/api/v1/academic-terms', termPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('semester');

        $this->postJson('/api/v1/academic-terms', termPayload(['semester' => 2]))->assertCreated();
    });

    test('PATCH checks the end date against the stored start date', function (): void {
        signInAs('registrar');
        $term = AcademicTerm::factory()->create(['start_date' => '2026-08-10', 'end_date' => '2026-12-18']);

        $this->patchJson("/api/v1/academic-terms/{$term->id}", ['end_date' => '2026-08-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    });

    test('professor and dean can list terms but not create them', function (string $role): void {
        signInAs($role);

        $this->getJson('/api/v1/academic-terms')->assertOk();
        $this->postJson('/api/v1/academic-terms', termPayload())->assertForbidden();
    })->with(['professor', 'dean']);
});

describe('archiving', function (): void {
    test('an archived term rejects ordinary edits and keeps its data', function (): void {
        signInAs('registrar');
        $term = AcademicTerm::factory()->archived()->create(['academic_year' => '2025-2026']);

        $this->patchJson("/api/v1/academic-terms/{$term->id}", ['semester' => 2])
            ->assertForbidden()
            ->assertJsonPath('message', 'Archived terms are read-only. Reopen the term to correct it.');
        $this->putJson("/api/v1/academic-terms/{$term->id}", termPayload())->assertForbidden();
        $this->deleteJson("/api/v1/academic-terms/{$term->id}")->assertForbidden();

        $this->assertDatabaseHas('academic_terms', ['id' => $term->id, 'semester' => 1, 'deleted_at' => null]);
    });

    test('registrar archives and reopens a term to correct it', function (): void {
        signInAs('registrar');
        $term = AcademicTerm::factory()->create();

        $this->postJson("/api/v1/academic-terms/{$term->id}/archive")
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'archived');
        $this->postJson("/api/v1/academic-terms/{$term->id}/archive")->assertForbidden();

        $this->postJson("/api/v1/academic-terms/{$term->id}/reopen")
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'active');
        $this->patchJson("/api/v1/academic-terms/{$term->id}", ['semester' => 2])->assertOk();
    });

    test('only authorized users can archive or reopen', function (): void {
        signInAs('dean');
        $active = AcademicTerm::factory()->create();
        $archived = AcademicTerm::factory()->archived()->create();

        $this->postJson("/api/v1/academic-terms/{$active->id}/archive")->assertForbidden();
        $this->postJson("/api/v1/academic-terms/{$archived->id}/reopen")->assertForbidden();
    });

    test('a term with schedule entries cannot be deleted', function (): void {
        signInAs('registrar');
        $schedule = WorkloadSchedule::factory()->create();

        $this->deleteJson("/api/v1/academic-terms/{$schedule->academic_term_id}")->assertForbidden();
    });
});

describe('term-scoped schedules', function (): void {
    beforeEach(function (): void {
        signInAs('registrar');
        $this->faculty = User::factory()->create();
        $this->type = WorkloadType::factory()->create();
    });

    test('listing schedules requires an explicit term', function (): void {
        $this->getJson('/api/v1/workload-schedules')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filter.academic_term_id');
    });

    test('records from different terms stay separate', function (): void {
        $first = AcademicTerm::factory()->create();
        $second = AcademicTerm::factory()->create();
        $shared = ['faculty_id' => $this->faculty->id, 'workload_type_id' => $this->type->id];

        WorkloadSchedule::factory()->count(2)->create(['academic_term_id' => $first->id, ...$shared]);
        WorkloadSchedule::factory()->create(['academic_term_id' => $second->id, ...$shared]);

        $this->getJson("/api/v1/workload-schedules?filter[academic_term_id]={$first->id}")
            ->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/v1/workload-schedules?filter[academic_term_id]={$second->id}")
            ->assertOk()->assertJsonCount(1, 'data');
    });

    test('new entries cannot be added to an archived term', function (): void {
        $archived = AcademicTerm::factory()->archived()->create();

        $this->postJson('/api/v1/workload-schedules', [
            'academic_term_id' => $archived->id,
            'is_on_site' => true,
            'time_start' => '08:00',
            'time_end' => '09:00',
            'day' => 'mon',
            'workload_type_id' => $this->type->id,
            'faculty_id' => $this->faculty->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('academic_term_id');
    });

    test('entries in an archived term are read-only', function (): void {
        $schedule = WorkloadSchedule::factory()->create([
            'academic_term_id' => AcademicTerm::factory()->archived(),
            'faculty_id' => $this->faculty->id,
            'workload_type_id' => $this->type->id,
            'day' => 'mon',
        ]);

        $this->patchJson("/api/v1/workload-schedules/{$schedule->id}", ['day' => 'tue'])
            ->assertForbidden()
            ->assertJsonPath('message', 'This entry belongs to an archived term and is read-only.');
        $this->deleteJson("/api/v1/workload-schedules/{$schedule->id}")->assertForbidden();

        $this->assertDatabaseHas('workload_schedules', ['id' => $schedule->id, 'day' => 'mon', 'deleted_at' => null]);
    });
});
