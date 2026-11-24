<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\WorkloadSchedule;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

test('faculty directory enforces permissions and supports the account lifecycle', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $directory = '/api/v1/faculty-accounts';
    $registrar = User::factory()->create()->assignRole('registrar');
    $dean = User::factory()->create()->assignRole('dean');
    $professor = User::factory()->create()->assignRole('professor');

    Sanctum::actingAs($professor);
    $this->getJson($directory)->assertForbidden();

    Sanctum::actingAs($registrar);
    $this->postJson('/api/v1/users', [
        'first_name' => 'Mina', 'last_name' => 'Velasco', 'major' => 'Information Systems',
        'email' => 'mina.velasco@example.test', 'password' => 'initial-password',
        'workload_hours' => 18, 'overload_priority' => 2,
    ])->assertCreated()->assertDontSee('initial-password');
    $member = User::query()->where('email', 'mina.velasco@example.test')->firstOrFail();
    $url = "$directory/{$member->public_id}";
    expect($member->hasRole('professor'))->toBeTrue();
    $this->getJson("$directory?q=information")->assertOk()->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Mina Velasco')->assertJsonPath('data.0.workload_hours', 18);
    $this->getJson($directory)->assertOk()->assertJsonPath('total', 2);

    Sanctum::actingAs($dean);
    $this->getJson("$directory?q=velasco")->assertOk()->assertJsonMissingPath('data.0.birth_date');
    $this->deleteJson($url)->assertForbidden();

    Sanctum::actingAs($registrar);
    $this->patchJson("/api/v1/users/{$member->public_id}", [
        'workload_hours' => 20, 'password' => 'replacement-password',
    ])->assertOk();
    expect(Hash::check('replacement-password', $member->refresh()->password))->toBeTrue();

    $assigned = WorkloadSchedule::factory()->create(['faculty_id' => $member->id]);
    $this->deleteJson($url)->assertConflict();
    $assigned->delete();
    $member->createToken('old session');
    $this->deleteJson($url)->assertNoContent();
    $this->assertSoftDeleted($member);
    expect($member->tokens()->count())->toBe(0);
    $this->getJson("$directory?q=velasco")->assertOk()->assertJsonPath('total', 0);
    $this->getJson("$directory?status=archived")->assertOk()->assertJsonPath('data.0.public_id', $member->public_id);
    $this->postJson("$url/restore")->assertNoContent();
    $this->getJson("$directory?q=velasco")->assertOk()->assertJsonPath('data.0.workload_hours', 20);
    $this->assertDatabaseHas('audit_logs', ['action' => 'faculty.restored', 'subject_id' => (string) $member->id]);
});
