<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\FacultyDesignation;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Services\AuditLog;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->registrar = User::factory()->create()->assignRole('registrar');
    $this->term = AcademicTerm::factory()->create();
});

function auditRows(string $action): array
{
    return DB::table('audit_logs')->where('action', $action)->orderBy('id')->get()
        ->map(fn (object $row): array => [
            ...(array) $row,
            'old_values' => json_decode((string) $row->old_values, true),
            'new_values' => json_decode((string) $row->new_values, true),
            'context' => json_decode((string) $row->context, true),
        ])->all();
}

test('workload-policy changes record old value, new value, actor and time', function (): void {
    Sanctum::actingAs($this->registrar);
    $designation = FacultyDesignation::factory()->create(['name' => 'Instructor I']);
    $url = "/api/v1/academic-terms/{$this->term->id}/workload-policies/{$designation->id}";
    $limits = ['teaching_limit' => 18, 'research_limit' => 3, 'teaching_unit' => 'units', 'research_unit' => 'credits', 'credit_conversion_rules' => null];

    $this->putJson($url, $limits)->assertCreated();
    $this->putJson($url, [...$limits, 'research_limit' => 6])->assertCreated();

    [$first, $second] = auditRows('workload_policy.updated');
    expect($first['old_values'])->toBeNull()
        ->and((float) $second['old_values']['research_limit'])->toBe(3.0)
        ->and((float) $second['new_values']['research_limit'])->toBe(6.0)
        ->and((float) $second['new_values']['teaching_limit'])->toBe(18.0)
        ->and($second['actor_id'])->toBe($this->registrar->id)
        ->and($second['academic_term_id'])->toBe($this->term->id)
        ->and($second['subject_id'])->toBe($designation->id)
        ->and($second['created_at'])->not->toBeNull();
});

test('schedule edits are audited with what changed', function (): void {
    Sanctum::actingAs($this->registrar);
    $entry = WorkloadSchedule::factory()->create(['academic_term_id' => $this->term->id, 'day' => 'mon', 'time_start' => '08:00:00', 'time_end' => '09:00:00']);
    $entry->update(['day' => 'tue']);
    $entry->delete();

    $created = auditRows('workload_schedule.created');
    $updated = auditRows('workload_schedule.updated');
    expect($created)->toHaveCount(1)
        ->and($created[0]['new_values']['day'])->toBe('mon')
        ->and($updated[0]['old_values'])->toBe(['day' => 'mon'])
        ->and($updated[0]['new_values'])->toBe(['day' => 'tue'])
        ->and($updated[0]['actor_id'])->toBe($this->registrar->id)
        ->and(auditRows('workload_schedule.deleted'))->toHaveCount(1);
});

test('drafting, publishing and archiving a version are audited', function (): void {
    Sanctum::actingAs($this->registrar);
    $versions = "/api/v1/academic-terms/{$this->term->id}/schedule-versions";

    $id = $this->postJson($versions)->assertCreated()->json('id');
    $this->postJson("{$versions}/{$id}/publish")->assertNoContent();
    $this->postJson("{$versions}/{$id}/archive")->assertNoContent();

    expect(collect(['schedule_version.drafted', 'schedule_version.published', 'schedule_version.archived'])
        ->map(fn (string $action): ?string => auditRows($action)[0]['subject_id'] ?? null)->all())
        ->toBe([(string) $id, (string) $id, (string) $id]);
});

test('exports are audited with their scope', function (): void {
    Sanctum::actingAs($this->registrar);
    $versions = "/api/v1/academic-terms/{$this->term->id}/schedule-versions";
    $id = $this->postJson($versions)->assertCreated()->json('id');

    $this->get("/api/v1/academic-terms/{$this->term->id}/exports/complete?version={$id}")->assertOk()->streamedContent();

    $row = auditRows('export.complete')[0];
    expect($row['actor_id'])->toBe($this->registrar->id)
        ->and($row['context']['status'])->toBe('draft')
        ->and($row['academic_term_id'])->toBe($this->term->id);
});

test('secrets are redacted from audit entries at any depth', function (): void {
    AuditLog::record('test.redaction', new: [
        'password' => 'hunter2', 'nested' => ['access_token' => 'abc', 'api_key' => 'k', 'kept' => 'visible'],
    ], context: ['Authorization' => 'Bearer abc']);

    $row = auditRows('test.redaction')[0];
    expect($row['new_values'])->toEqual(['password' => AuditLog::REDACTED, 'nested' => ['access_token' => AuditLog::REDACTED, 'api_key' => AuditLog::REDACTED, 'kept' => 'visible']])
        ->and($row['context']['Authorization'])->toBe(AuditLog::REDACTED);
});

test('administrators can read and filter the audit log; faculty cannot', function (): void {
    AuditLog::record('auth.login', actorId: $this->registrar->id);
    AuditLog::record('export.faculty', termId: $this->term->id);

    Sanctum::actingAs($this->registrar);
    $this->getJson('/api/v1/audit-logs?filter[action]=auth.')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.action', 'auth.login')
        ->assertJsonPath('data.0.actor_name', $this->registrar->name);
    $this->getJson("/api/v1/audit-logs?filter[academic_term_id]={$this->term->id}")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.action', 'export.faculty');

    Sanctum::actingAs(User::factory()->create()->assignRole('dean'));
    $this->getJson('/api/v1/audit-logs')->assertOk();

    Sanctum::actingAs(User::factory()->create()->assignRole('professor'));
    $this->getJson('/api/v1/audit-logs')->assertForbidden();
});
