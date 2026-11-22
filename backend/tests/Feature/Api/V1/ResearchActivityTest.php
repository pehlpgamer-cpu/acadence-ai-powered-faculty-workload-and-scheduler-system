<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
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
    $this->postJson($url, [...$input, 'blocks' => [[...$block, 'time_end' => '07:00']]])->assertUnprocessable();
    $this->postJson($url, [...$input, 'blocks' => [$block, $block]])->assertUnprocessable();
    $id = $this->postJson($url, $input)->assertCreated()->json('id');
    $this->postJson($url, ['title' => 'Literature review', 'credited_workload' => 1, 'blocks' => []])->assertCreated();
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '3.25')
        ->assertJsonCount(0, 'research.activities.0.blocks')->assertJsonCount(2, 'research.activities.1.blocks');
    $this->putJson("$url/$id", [...$input, 'blocks' => []])->assertNoContent();
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '3.25')
        ->assertJsonCount(0, 'research.activities.1.blocks');
    $term->archive();
    $this->deleteJson("$url/$id")->assertUnprocessable();

    Sanctum::actingAs($faculty);
    $this->postJson($url, $input)->assertForbidden();
    $this->getJson($profile)->assertOk()->assertJsonPath('research.credited_workload', '3.25');
});
