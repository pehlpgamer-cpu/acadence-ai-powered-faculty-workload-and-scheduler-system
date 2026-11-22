<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\FacultyDesignation;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->term = AcademicTerm::factory()->create();
});

test('faculty list only their own schedule entries, whatever filter they send', function (): void {
    $ana = User::factory()->create()->assignRole('professor');
    $ben = User::factory()->create()->assignRole('professor');
    WorkloadSchedule::factory()->count(2)->create(['academic_term_id' => $this->term->id, 'faculty_id' => $ana->id]);
    WorkloadSchedule::factory()->create(['academic_term_id' => $this->term->id, 'faculty_id' => $ben->id]);
    $url = "/api/v1/workload-schedules?filter[academic_term_id]={$this->term->id}";

    Sanctum::actingAs($ana);
    $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.faculty_id', $ana->id);
    $this->getJson("{$url}&filter[faculty_id]={$ben->id}")->assertOk()->assertJsonCount(0, 'data');

    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $this->getJson($url)->assertOk()->assertJsonCount(3, 'data');

    Sanctum::actingAs(User::factory()->create());
    $this->getJson($url)->assertForbidden();
});

/*
 * Direct API requests: every workflow-changing action is admin-only, even for the dean
 * (who reads everything) and for faculty. The UI hides the same actions via /auth/me.
 */
test('workflow-changing actions are refused to non-admins', function (string $role, string $method, Closure $url, array $body): void {
    $designation = FacultyDesignation::factory()->create();
    $faculty = User::factory()->create()->assignRole('professor');
    Sanctum::actingAs(User::factory()->create()->assignRole($role));

    $this->json($method, $url($this->term, $designation, $faculty), $body)->assertForbidden();
})->with(['dean', 'professor'])->with([
    'assign designation' => ['PUT', fn ($term, $designation, $faculty) => "/api/v1/academic-terms/{$term->id}/faculty/{$faculty->id}/designation", []],
    'edit workload policy' => ['PUT', fn ($term, $designation) => "/api/v1/academic-terms/{$term->id}/workload-policies/{$designation->id}", []],
    'create designation' => ['POST', fn () => '/api/v1/faculty-designations', ['name' => 'Dean']],
    'start draft' => ['POST', fn ($term) => "/api/v1/academic-terms/{$term->id}/schedule-versions", []],
    'publish version' => ['POST', fn ($term) => "/api/v1/academic-terms/{$term->id}/schedule-versions/1/publish", []],
    'archive version' => ['POST', fn ($term) => "/api/v1/academic-terms/{$term->id}/schedule-versions/1/archive", []],
    'generate schedule' => ['POST', fn ($term) => "/api/v1/academic-terms/{$term->id}/generation-runs", []],
    'archive term' => ['POST', fn ($term) => "/api/v1/academic-terms/{$term->id}/archive", []],
]);

test('exports are scoped: complete and section exports are admin reads, faculty only get their own', function (): void {
    $ana = User::factory()->create()->assignRole('professor');
    $ben = User::factory()->create()->assignRole('professor');
    Sanctum::actingAs($ana);
    $base = "/api/v1/academic-terms/{$this->term->id}/exports";

    $this->getJson("{$base}/complete")->assertForbidden();
    $this->getJson("{$base}/sections?college_year=1")->assertForbidden();
    $this->getJson("{$base}/faculty?faculty_ids[]={$ben->id}")->assertForbidden();
    $this->getJson("{$base}/faculty")->assertUnprocessable()->assertJsonValidationErrors('version');
});

test('exports and generation have their own rate limits', function (): void {
    Bus::fake();
    Http::fake();
    $registrar = User::factory()->create()->assignRole('registrar');
    Sanctum::actingAs($registrar);
    $type = WorkloadType::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->getJson("/api/v1/academic-terms/{$this->term->id}/exports/complete")->assertUnprocessable();
    }
    $this->getJson("/api/v1/academic-terms/{$this->term->id}/exports/complete")->assertTooManyRequests();

    foreach (range(1, 6) as $attempt) {
        $status = $this->postJson("/api/v1/academic-terms/{$this->term->id}/generation-runs", [
            'request_key' => (string) Str::uuid(), 'workload_type_id' => $type->id,
        ])->status();
        expect($status)->not->toBe(429);
    }
    $this->postJson("/api/v1/academic-terms/{$this->term->id}/generation-runs", [])->assertTooManyRequests();
});
