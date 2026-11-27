<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\FacultyDesignation;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    $program = Program::factory()->create(['code' => 'BSIT']);
    $section = CollegeSection::factory()->create([
        'academic_term_id' => $term->id, 'program_id' => $program->id, 'college_year' => 1, 'section_code' => 'F1',
    ]);
    foreach (['IT101' => 120, 'IT102' => 180] as $code => $minutes) {
        $course = Course::factory()->create([
            'course_code' => $code, 'lecture_minutes' => $minutes, 'laboratory_minutes' => 0,
        ]);
        DB::table('course_offerings')->insert([
            'id' => Str::uuid(), 'academic_term_id' => $term->id,
            'college_section_id' => $section->id, 'course_id' => $course->id,
        ]);
    }
    $this->postJson("$versions/$revision/publish")->assertUnprocessable()->assertJsonPath('errors.course_offerings', [
        'IT101 for BSIT 1-F1 needs 120 more minutes per week (0 of 120 scheduled).',
        'IT102 for BSIT 1-F1 needs 180 more minutes per week (0 of 180 scheduled).',
    ]);
    $this->getJson("$versions/$revision")->assertOk()->assertJsonPath('status', 'draft');

    Sanctum::actingAs($faculty);
    $this->getJson("$versions/$version")->assertForbidden();
});
