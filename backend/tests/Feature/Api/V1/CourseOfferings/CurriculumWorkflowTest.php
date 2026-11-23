<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CurriculumVersion;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkloadSchedule;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

test('a registrar can publish and clone curricula, preview section courses, and retry adding offerings', function (): void {
    $this->seed(RolePermissionSeeder::class);
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $program = Program::factory()->create();
    $otherProgram = Program::factory()->create();
    $term = AcademicTerm::factory()->create(['semester' => 1]);
    $courses = Course::factory()->count(3)->create();
    [$first, $later, $exception] = $courses->modelKeys();
    $versions = "/api/v1/programs/{$program->id}/curriculums";

    $version = $this->postJson($versions, ['name' => '2026 cohort'])->assertCreated()->json('data.id');
    $draft = [
        ['course_id' => $first, 'college_year' => 1, 'semester' => 1],
        ['course_id' => $later, 'college_year' => 1, 'semester' => 2],
    ];
    $this->patchJson("$versions/$version", ['placements' => $draft])->assertOk();
    $section = [
        'academic_term_id' => $term->id, 'program_id' => $program->id, 'curriculum_version_id' => $version,
        'college_year' => 1, 'section_number' => 1, 'section_code' => 'F1', 'student_quantity' => 38,
    ];
    $this->postJson('/api/v1/college-sections', $section)
        ->assertUnprocessable()->assertJsonValidationErrors('curriculum_version_id');
    $this->postJson("$versions/$version/publish")->assertOk()->assertJsonPath('data.status', 'published');
    $this->deleteJson("/api/v1/courses/$later")->assertForbidden()->assertJsonPath('message', 'This course is part of a curriculum version.');
    $this->patchJson("$versions/$version", ['placements' => []])
        ->assertUnprocessable()->assertJsonValidationErrors('curriculum');
    $this->postJson('/api/v1/college-sections', [...$section, 'program_id' => $otherProgram->id])
        ->assertUnprocessable()->assertJsonValidationErrors('curriculum_version_id');

    $sectionId = $this->postJson('/api/v1/college-sections', $section)->assertCreated()->json('data.id');
    $bulk = "/api/v1/college-sections/$sectionId/curriculum-offerings";
    $this->getJson($bulk)->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.course_id', $first)->assertJsonPath('data.0.offering_id', null);
    $this->postJson($bulk, ['curriculum_version_id' => $version, 'course_ids' => [$first, $later]])
        ->assertUnprocessable()->assertJsonValidationErrors('course_ids');
    $this->assertDatabaseCount('course_offerings', 0);
    $input = ['curriculum_version_id' => $version, 'course_ids' => [$first]];
    $offering = $this->postJson($bulk, $input)->assertOk()->assertJsonCount(1, 'created')->json('created.0.id');
    $this->postJson($bulk, $input)->assertOk()->assertJsonCount(0, 'created')->assertJsonPath('already_offered.0.id', $offering);
    $this->getJson($bulk)->assertOk()->assertJsonPath('data.0.offering_id', $offering);

    $manual = ['academic_term_id' => $term->id, 'college_section_id' => $sectionId, 'course_id' => $exception];
    $this->postJson('/api/v1/course-offerings', $manual)->assertUnprocessable()->assertJsonValidationErrors('exception_reason');
    $this->postJson('/api/v1/course-offerings', $manual + ['exception_reason' => 'Catch-up class'])
        ->assertCreated()->assertJsonPath('data.attributes.exception_reason', 'Catch-up class');
    $next = $this->postJson($versions, ['name' => 'Next cohort', 'clone_from' => $version])
        ->assertCreated()->assertJsonCount(2, 'data.courses')->json('data.id');
    $this->patchJson("$versions/$next", ['placements' => [$draft[1]]])->assertOk();
    $this->postJson("$versions/$next/publish")->assertOk();
    $this->patchJson("/api/v1/college-sections/$sectionId", ['curriculum_version_id' => $next])
        ->assertUnprocessable()->assertJsonValidationErrors('curriculum_version_id');
    $this->postJson("$versions/$version/retire")->assertOk();
    $this->getJson($bulk)->assertOk()->assertJsonPath('data.0.course_id', $first);
    Sanctum::actingAs(User::factory()->create()->assignRole('professor'));
    $this->postJson($versions, ['name' => 'Denied'])->assertForbidden();
    $this->postJson($bulk, $input)->assertForbidden();
});

test('backfill preserves legacy offerings and standalone course references and can be repeated', function (): void {
    $term = AcademicTerm::factory()->create(['semester' => 2]);
    $section = CollegeSection::factory()->create(['academic_term_id' => $term->id, 'college_year' => 2]);
    $offering = CourseOffering::factory()->create([
        'academic_term_id' => $term->id, 'college_section_id' => $section->id,
    ]);
    $offering->delete();
    $legacy = WorkloadSchedule::factory()->create([
        'academic_term_id' => $term->id, 'course_id' => $offering->course_id,
    ]);
    $legacy->delete();

    $this->artisan('curriculum:reconcile')->assertFailed();
    expect($section->fresh()->curriculum_version_id)->toBeNull();
    $this->artisan('curriculum:reconcile --apply')->assertSuccessful();
    $version = $section->fresh()->curriculum_version_id;
    expect($version)->not->toBeNull();
    $this->artisan('curriculum:reconcile --apply')->assertSuccessful();
    expect($section->fresh()->curriculum_version_id)->toBe($version)
        ->and(CurriculumVersion::count())->toBe(1);
    $this->assertDatabaseHas('course_offerings', [
        'id' => $offering->id, 'exception_reason' => 'Existing offering preserved during curriculum migration.',
    ]);
    $this->assertDatabaseHas('workload_schedules', [
        'id' => $legacy->id, 'legacy_course_id' => $offering->course_id, 'standalone_term_id' => $term->id,
    ]);
    $this->assertSoftDeleted($legacy);
    $this->assertSoftDeleted($offering);
    expect(DB::table('curriculum_placements')->count())->toBe(0);
});
