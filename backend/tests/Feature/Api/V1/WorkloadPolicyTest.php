<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\User;
use App\Models\WorkloadSchedule;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

test('policy revisions preserve old limits and update the selected term summary', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create()->assignRole('registrar');
    $professor = User::factory()->create()->assignRole('professor');
    $designation = FacultyDesignation::factory()->create();
    $term = AcademicTerm::factory()->create(['semester' => 1]);
    $other = AcademicTerm::factory()->create(['semester' => 2]);
    $policy = "/api/v1/academic-terms/{$term->id}/workload-policies/{$designation->id}";
    $otherPolicy = "/api/v1/academic-terms/{$other->id}/workload-policies/{$designation->id}";
    $profile = "/api/v1/academic-terms/{$term->id}/faculty/{$professor->id}";
    $input = [
        'teaching_limit' => 18,
        'research_limit' => 6,
        'teaching_unit' => 'credits',
        'research_unit' => 'credits',
        'credit_conversion_rules' => null,
    ];

    Sanctum::actingAs($registrar);
    $this->putJson("$profile/designation", ['faculty_designation_id' => $designation->id])->assertNoContent();
    $this->putJson($policy, [...$input, 'research_limit' => -1])->assertUnprocessable();
    $first = $this->putJson($policy, $input)->assertCreated()->json('id');
    $second = $this->putJson($policy, [...$input, 'research_limit' => 0])->assertCreated()->json('id');
    $this->getJson($policy)->assertOk()
        ->assertJsonPath('data.0.id', $second)
        ->assertJsonPath('data.1.id', $first)
        ->assertJsonPath('data.0.changed_by', $registrar->id);
    $this->getJson($otherPolicy)->assertOk()->assertJsonCount(0, 'data');

    $limits = $this->getJson($profile)->assertOk()->json('workload_policy');
    expect((float) $limits['teaching_limit'])->toBe(18.0)
        ->and((float) $limits['research_limit'])->toBe(0.0);
    $this->assertDatabaseHas('workload_policy_revisions', ['id' => $first, 'research_limit' => 6]);

    $term->archive();
    $this->putJson($policy, $input)->assertUnprocessable();
    Sanctum::actingAs($professor);
    $this->putJson($policy, $input)->assertForbidden();
    $this->getJson($policy)->assertForbidden();
    $this->getJson($profile)->assertOk()->assertJsonPath('workload_policy.id', $second);
});

test('teaching assessment counts scheduled hours and credits each offering once', function (): void {
    $course = Course::factory()->create(['units' => 3]);
    $offering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $faculty = User::factory()->create();
    WorkloadSchedule::factory()->count(2)->create([
        'academic_term_id' => $offering->academic_term_id,
        'faculty_id' => $faculty->id,
        'course_id' => $course->id,
        'course_offering_id' => $offering->id,
        'time_start' => '08:00:00',
        'time_end' => '09:30:00',
    ]);
    $schedules = WorkloadSchedule::query()->where('faculty_id', $faculty->id);
    $policy = (object) [
        'teaching_limit' => 7,
        'teaching_per_scheduled_hour' => 2,
        'teaching_per_course_unit' => 1,
    ];

    expect(\App\Services\WorkloadPolicies::assessTeaching($schedules, $policy))
        ->toMatchArray(['actual' => '9.00', 'excess' => '2.00', 'status' => 'exceeded']);
});
