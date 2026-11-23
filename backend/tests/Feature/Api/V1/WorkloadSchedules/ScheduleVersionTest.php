<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

test('publishing enforces workload limits and freezes policy values across draft revisions', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create()->assignRole('registrar');
    $faculty = User::factory()->create()->assignRole('professor');
    $term = AcademicTerm::factory()->create();
    $designation = FacultyDesignation::factory()->create();
    $profile = "/api/v1/academic-terms/{$term->id}/faculty/{$faculty->id}";
    $versions = "/api/v1/academic-terms/{$term->id}/schedule-versions";
    $policy = "/api/v1/academic-terms/{$term->id}/workload-policies/{$designation->id}";
    $limits = [
        'teaching_limit' => 12, 'research_limit' => 3, 'teaching_unit' => 'credits',
        'research_unit' => 'credits', 'credit_conversion_rules' => null,
    ];
    $activity = ['title' => 'Research project', 'credited_workload' => 3, 'blocks' => []];

    Sanctum::actingAs($registrar);
    $this->putJson("$profile/designation", ['faculty_designation_id' => $designation->id])->assertNoContent();
    $this->putJson($policy, $limits)->assertCreated();
    $this->postJson("$profile/research-activities", $activity)->assertCreated();

    $version = $this->getJson($versions)->assertOk()->assertJsonPath('data.0.status', 'draft')->json('data.0.id');
    $this->putJson($policy, [...$limits, 'research_limit' => 1])->assertCreated();
    $this->getJson("$versions/$version")->assertOk()
        ->assertJsonPath('snapshot.faculty_workloads.0.research_assessment.status', 'exceeded');
    $this->postJson("$versions/$version/publish")->assertUnprocessable()->assertJsonValidationErrors('research_limit');
    $this->putJson($policy, $limits)->assertCreated();
    $this->postJson("$versions/$version/publish")->assertNoContent();
    $this->postJson("$versions/$version/publish")->assertUnprocessable();
    $this->postJson("$profile/research-activities", $activity)->assertUnprocessable();

    $this->putJson($policy, [...$limits, 'research_limit' => 10])->assertCreated();
    $revision = $this->postJson($versions)->assertCreated()->json('id');
    $this->postJson("$profile/research-activities", $activity)->assertCreated();
    $this->getJson("$versions/$version")->assertOk()
        ->assertJsonPath('snapshot.faculty_workloads.0.research_assessment.status', 'at_limit')
        ->assertJsonCount(1, 'snapshot.faculty_workloads.0.research.activities');
    $this->getJson("$versions/$revision")->assertOk()
        ->assertJsonPath('snapshot.faculty_workloads.0.research_assessment.status', 'normal')
        ->assertJsonCount(2, 'snapshot.faculty_workloads.0.research.activities');
    $this->postJson("$versions/$version/archive")->assertNoContent();

    CourseOffering::factory()->create(['academic_term_id' => $term->id]);
    $this->postJson("$versions/$revision/publish")->assertUnprocessable()->assertJsonValidationErrors('course_offerings');

    Sanctum::actingAs($faculty);
    $this->getJson("$versions/$version")->assertForbidden();
});
