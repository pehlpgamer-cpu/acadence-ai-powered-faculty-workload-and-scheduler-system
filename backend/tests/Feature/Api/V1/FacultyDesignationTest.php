<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

test('faculty designations are scoped by term, preserved after catalog retirement and protected by permissions', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create()->assignRole('registrar');
    $professor = User::factory()->create()->assignRole('professor');
    $first = AcademicTerm::factory()->create(['semester' => 1]);
    $second = AcademicTerm::factory()->create(['semester' => 2]);
    $catalog = '/api/v1/faculty-designations';
    $profile = "/api/v1/academic-terms/{$first->id}/faculty/{$professor->id}";
    $nextProfile = "/api/v1/academic-terms/{$second->id}/faculty/{$professor->id}";

    Sanctum::actingAs($registrar);
    $id = $this->postJson($catalog, ['name' => 'Department Chair'])->assertCreated()->json('id');
    $payload = ['faculty_designation_id' => $id];
    $this->putJson("$profile/designation", $payload)->assertNoContent();
    $this->getJson("/api/v1/academic-terms/{$first->id}/faculty")
        ->assertOk()->assertJsonPath('data.0.designation_name', 'Department Chair');
    $this->getJson($nextProfile)->assertOk()->assertJsonPath('designation', null);
    $first->archive();
    $this->putJson("$profile/designation", $payload)->assertUnprocessable();
    $this->patchJson("$catalog/$id", ['name' => 'Program Chair'])->assertOk();
    $this->putJson("$nextProfile/designation", $payload)->assertNoContent();
    $this->deleteJson("$catalog/$id")->assertNoContent();

    Sanctum::actingAs($professor);
    $this->getJson($profile)->assertOk()
        ->assertJsonPath('designation.designation_name', 'Department Chair')
        ->assertJsonPath('workload_policy_status', 'workload policy not configured');
    $this->getJson($nextProfile)->assertOk()->assertJsonPath('designation.designation_name', 'Program Chair');
    $this->putJson("$nextProfile/designation", $payload)->assertForbidden();
    $this->postJson($catalog, ['name' => 'New designation'])->assertForbidden();
});
