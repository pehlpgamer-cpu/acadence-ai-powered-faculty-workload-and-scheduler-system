<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\FacultyDesignation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

test('research workload counts each activity once regardless of scheduled blocks', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create()->assignRole('registrar');
    $faculty = User::factory()->create()->assignRole('professor');
    $term = AcademicTerm::factory()->create();
    $profile = "/api/v1/academic-terms/{$term->id}/faculty/{$faculty->id}";
    $url = "$profile/research-activities";
    $block = ['day' => 'mon', 'time_start' => '08:00', 'time_end' => '09:00'];
    $input = ['title' => 'Research project', 'credited_workload' => '2.25', 'blocks' => [$block, [...$block, 'day' => 'wed']]];

    Sanctum::actingAs($registrar);
    $designation = FacultyDesignation::factory()->create();
    $policy = "/api/v1/academic-terms/{$term->id}/workload-policies/{$designation->id}";
    $this->putJson("$profile/designation", ['faculty_designation_id' => $designation->id])->assertNoContent();
    $limits = [
        'teaching_limit' => 18, 'research_limit' => 3, 'teaching_unit' => 'credits',
        'research_unit' => 'credits', 'credit_conversion_rules' => null,
    ];
    $this->putJson($policy, $limits)->assertCreated();
    $this->postJson($url, [...$input, 'blocks' => [[...$block, 'time_end' => '07:00']]])->assertUnprocessable();
    $this->postJson($url, [...$input, 'blocks' => [$block, $block]])->assertUnprocessable();
    $id = $this->postJson($url, $input)->assertCreated()->json('id');
    $review = ['title' => 'Literature review', 'credited_workload' => 1, 'blocks' => []];
    $this->postJson("$url/preview", $review)->assertUnprocessable()->assertJsonValidationErrors('credited_workload');
    $this->postJson($url, $review)->assertUnprocessable()->assertJsonValidationErrors('credited_workload');
    $this->putJson("$url/$id", [...$input, 'credited_workload' => '3.25'])
        ->assertUnprocessable()->assertJsonValidationErrors('credited_workload');
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '2.25');
    $this->putJson($policy, [...$limits, 'research_limit' => '3.25'])->assertCreated();
    $this->postJson($url, $review)->assertCreated();
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '3.25')
        ->assertJsonPath('research_assessment.status', 'at_limit')
        ->assertJsonCount(0, 'research.activities.0.blocks')->assertJsonCount(2, 'research.activities.1.blocks');
    $this->postJson("$url/$id/preview", $input)->assertOk()
        ->assertJsonPath('assessment.status', 'at_limit');
    $this->postJson("$url/preview", $input)->assertUnprocessable();
    $this->getJson("/api/v1/academic-terms/{$term->id}/workload-calendar?resource={$faculty->id}")->assertOk()
        ->assertJsonPath('faculty.faculty_id', $faculty->id);
    $this->putJson("$url/$id", [...$input, 'blocks' => []])->assertNoContent();
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '3.25')
        ->assertJsonCount(0, 'research.activities.1.blocks');
    $this->putJson($policy, [...$limits, 'research_limit' => 4])->assertCreated();
    $this->getJson($profile)->assertOk()->assertJsonPath('research_assessment.status', 'normal');
    $term->archive();
    $this->deleteJson("$url/$id")->assertUnprocessable();

    Sanctum::actingAs($faculty);
    $this->getJson("/api/v1/academic-terms/{$term->id}/workload-calendar?resource={$registrar->id}")->assertOk()
        ->assertJsonPath('resource', (string) $faculty->id)
        ->assertJsonCount(0, 'entries')->assertJsonCount(0, 'versions');
    $this->postJson("$url/preview", $input)->assertForbidden();
    $this->postJson($url, $input)->assertForbidden();
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '3.25');
});
