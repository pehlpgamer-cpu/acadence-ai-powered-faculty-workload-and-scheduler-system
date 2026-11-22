<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\User;
use App\Services\ExportRuns;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake(ExportRuns::DISK);
    $this->registrar = User::factory()->create()->assignRole('registrar');
    $this->term = AcademicTerm::factory()->create();
    $this->url = "/api/v1/academic-terms/{$this->term->id}/export-runs";
});

test('a queued complete export can be polled and downloaded by its requester only', function (): void {
    Sanctum::actingAs($this->registrar);
    $this->postJson($this->url, ['scope' => 'complete'])->assertUnprocessable()->assertJsonValidationErrors('version');
    $version = $this->postJson("/api/v1/academic-terms/{$this->term->id}/schedule-versions")->assertCreated()->json('id');

    // The test queue is synchronous, so the job has already finished when 202 comes back.
    $id = $this->postJson($this->url, ['scope' => 'complete', 'version' => $version])->assertAccepted()->json('id');
    $this->getJson("/api/v1/export-runs/{$id}")->assertOk()
        ->assertJsonPath('status', 'completed')
        ->assertJsonPath('filename', fn (string $name): bool => str_ends_with($name, '.xlsx'));
    $this->get("/api/v1/export-runs/{$id}/download")->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    Storage::disk(ExportRuns::DISK)->assertExists(ExportRuns::path($id));

    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $this->getJson("/api/v1/export-runs/{$id}")->assertNotFound();

    Sanctum::actingAs(User::factory()->create()->assignRole('professor'));
    $this->getJson("/api/v1/export-runs/{$id}")->assertForbidden();
    $this->postJson($this->url, ['scope' => 'complete', 'version' => $version])->assertForbidden();
});

test('queued exports reject unknown scopes and are pruned after a day', function (): void {
    Sanctum::actingAs($this->registrar);
    $version = $this->postJson("/api/v1/academic-terms/{$this->term->id}/schedule-versions")->assertCreated()->json('id');
    $this->postJson($this->url, ['scope' => 'everything', 'version' => $version])->assertUnprocessable()->assertJsonValidationErrors('scope');

    $id = $this->postJson($this->url, ['scope' => 'complete', 'version' => $version])->assertAccepted()->json('id');
    expect(DB::table('audit_logs')->where('action', 'export.complete')->exists())->toBeTrue();

    $this->travel(ExportRuns::KEEP_HOURS + 1)->hours();
    expect(ExportRuns::prune())->toBe(1);
    Storage::disk(ExportRuns::DISK)->assertMissing(ExportRuns::path($id));
    $this->getJson("/api/v1/export-runs/{$id}")->assertNotFound();
});
