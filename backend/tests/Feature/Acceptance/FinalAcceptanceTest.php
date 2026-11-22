<?php

declare(strict_types=1);

use App\Jobs\GenerateSchedule;
use App\Models\AcademicTerm;
use App\Models\Building;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Program;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WorkloadType;
use App\Services\Scheduling\ScheduleProvider;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/*
 * Checklist item 25: the final acceptance demonstration, end to end through the API.
 * Every step is labelled "Demo N" to match the checklist. Only the LLM provider is faked.
 *
 * Evidence: set ACCEPTANCE_EVIDENCE_DIR to keep the exported workbooks, e.g.
 *   ACCEPTANCE_EVIDENCE_DIR=storage/app/acceptance php artisan test --filter=FinalAcceptance
 */

function acceptanceWorkbook(TestResponse $response, string $name): Spreadsheet
{
    $content = $response->assertOk()->streamedContent();
    $dir = getenv('ACCEPTANCE_EVIDENCE_DIR') ?: null;
    if ($dir !== null) {
        is_dir($dir) || mkdir($dir, 0755, true);
        file_put_contents("{$dir}/{$name}.xlsx", $content);
    }

    $path = tempnam(sys_get_temp_dir(), 'acceptance').'.xlsx';
    file_put_contents($path, $content);
    $workbook = IOFactory::load($path);
    unlink($path);

    return $workbook;
}

/** @return array<string, mixed> */
function acceptanceWorkload(TestResponse $version, int $facultyId): array
{
    return collect($version->json('snapshot.faculty_workloads'))->firstWhere('faculty_id', $facultyId);
}

test('final acceptance: designations, generation, warnings, blocking conflicts, publication, exports and archive', function (): void {
    Http::preventStrayRequests();
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create(['name' => 'Rita Registrar'])->assignRole('registrar');
    $ana = User::factory()->create(['name' => 'Ana Reyes'])->assignRole('professor');
    $ben = User::factory()->create(['name' => 'Ben Cruz'])->assignRole('professor');
    $term = AcademicTerm::factory()->create(['academic_year' => '2026-2027', 'semester' => 1]);
    $api = "/api/v1/academic-terms/{$term->id}";
    Sanctum::actingAs($registrar);

    // Catalog that the demo builds on.
    $bsit = Program::factory()->create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
    $section = CollegeSection::factory()->create([
        'academic_term_id' => $term->id, 'program_id' => $bsit->id, 'college_year' => 3,
        'section_code' => 'F1', 'section_number' => 1, 'student_quantity' => 30,
    ]);
    $web = Course::factory()->create(['course_code' => 'IT 301', 'course_description' => 'Web Systems', 'units' => 3, 'lecture_minutes' => 180, 'laboratory_minutes' => 0]);
    $security = Course::factory()->create(['course_code' => 'IT 302', 'course_description' => 'Security', 'units' => 2, 'lecture_minutes' => 60, 'laboratory_minutes' => 0]);
    $teachingType = WorkloadType::factory()->create();
    $consultationType = WorkloadType::factory()->create();

    // Demo 1: two designations with different teaching and research limits.
    $instructor = $this->postJson('/api/v1/faculty-designations', ['name' => 'Instructor I'])->assertCreated()->json('id');
    $professor = $this->postJson('/api/v1/faculty-designations', ['name' => 'Professor II'])->assertCreated()->json('id');
    $limits = ['teaching_unit' => 'credits', 'research_unit' => 'credits', 'credit_conversion_rules' => null, 'teaching_per_scheduled_hour' => 1];
    $instructorPolicy = [...$limits, 'teaching_limit' => 2, 'research_limit' => 1];
    $this->putJson("{$api}/workload-policies/{$instructor}", $instructorPolicy)->assertCreated();
    $this->putJson("{$api}/workload-policies/{$professor}", [...$limits, 'teaching_limit' => 10, 'research_limit' => 5])->assertCreated();

    // Demo 2: assign faculty to those designations for this term.
    $this->putJson("{$api}/faculty/{$ana->id}/designation", ['faculty_designation_id' => $instructor])->assertNoContent();
    $this->putJson("{$api}/faculty/{$ben->id}/designation", ['faculty_designation_id' => $professor])->assertNoContent();

    // Demo 3: offerings, research, rooms, eligibility and availability.
    $lecture = RoomType::query()->create(['type' => 'Lecture']);
    $room = Room::query()->create(['name' => 'CL 1', 'capacity' => 40, 'room_type_id' => $lecture->id, 'building_id' => Building::factory()->create()->id]);
    $this->postJson('/api/v1/course-offerings', [
        'academic_term_id' => $term->id, 'course_id' => $web->id, 'college_section_id' => $section->id, 'required_room_type_id' => $lecture->id,
    ])->assertCreated();
    $this->postJson('/api/v1/course-offerings', [
        'academic_term_id' => $term->id, 'course_id' => $security->id, 'college_section_id' => $section->id,
    ])->assertCreated();
    $webOffering = CourseOffering::query()->where('course_id', $web->id)->value('id');
    $securityOffering = CourseOffering::query()->where('course_id', $security->id)->value('id');
    $this->postJson('/api/v1/faculty-courses', ['course_id' => $web->id, 'faculty_id' => $ana->id])->assertCreated();
    $this->postJson('/api/v1/faculty-courses', ['course_id' => $security->id, 'faculty_id' => $ben->id])->assertCreated();
    $this->postJson("{$api}/scheduling-windows", [
        'kind' => 'unavailable', 'faculty_id' => $ben->id, 'day' => 'fri', 'time_start' => '07:30', 'time_end' => '12:00',
    ])->assertCreated();
    $capstone = $this->postJson("{$api}/faculty/{$ana->id}/research-activities", [
        'title' => 'Capstone advising', 'credited_workload' => 3,
        'blocks' => [['day' => 'thu', 'time_start' => '14:00', 'time_end' => '17:00']],
    ])->assertCreated()->json('id');
    $this->postJson("{$api}/faculty/{$ana->id}/research-activities", [
        'title' => 'Ethics review', 'credited_workload' => 1.5, 'blocks' => [],
    ])->assertCreated();
    $block = DB::table('research_blocks')->where('research_activity_id', $capstone)->value('id');

    // Demo 4: generate a conflict-free draft (queued run; the provider is the only fake).
    $this->getJson("{$api}/generation-preflight")->assertOk()->assertJsonPath('offerings', 2)->assertJsonPath('issues', []);
    Queue::fake();
    $run = $this->postJson("{$api}/generation-runs", ['request_key' => (string) Str::uuid(), 'workload_type_id' => $teachingType->id])
        ->assertAccepted()->json('id');
    $provider = Mockery::mock(ScheduleProvider::class);
    $provider->shouldReceive('propose')->once()->andReturn([
        'teaching' => [
            ['course_offering_id' => $webOffering, 'faculty_id' => $ana->id, 'room_id' => $room->id, 'day' => 'mon', 'time_start' => '07:30', 'time_end' => '09:00'],
            ['course_offering_id' => $webOffering, 'faculty_id' => $ana->id, 'room_id' => $room->id, 'day' => 'wed', 'time_start' => '07:30', 'time_end' => '09:00'],
            ['course_offering_id' => $securityOffering, 'faculty_id' => $ben->id, 'room_id' => null, 'day' => 'tue', 'time_start' => '10:00', 'time_end' => '11:00'],
        ],
        'research' => [['research_block_id' => $block, 'day' => 'thu', 'time_start' => '14:00', 'time_end' => '17:00']],
        'unresolved' => [],
    ]);
    app()->instance(ScheduleProvider::class, $provider);
    app()->call([new GenerateSchedule($run), 'handle']);
    $generated = $this->getJson("{$api}/generation-runs/{$run}")->assertOk()->assertJsonPath('status', 'completed');

    // Demo 5 and 6: Ana is over both limits (3 teaching hours x 1 credit > 2; 3 + 1.5 research credits > 1).
    expect(collect($generated->json('result.warnings'))->pluck('faculty_id')->all())->toBe([$ana->id]);
    $this->getJson("{$api}/faculty/{$ana->id}")->assertOk()
        ->assertJsonPath('designation.designation_name', 'Instructor I')
        ->assertJsonPath('teaching_assessment.status', 'exceeded')
        ->assertJsonPath('teaching_assessment.excess', '1.00')
        ->assertJsonPath('research_assessment.status', 'exceeded')
        ->assertJsonPath('research_assessment.excess', '3.50');
    $this->getJson("{$api}/faculty/{$ben->id}")->assertOk()->assertJsonPath('teaching_assessment.status', 'normal');

    // Demo 7: save more work and publish despite both warnings.
    $consultation = [
        'academic_term_id' => $term->id, 'faculty_id' => $ana->id, 'workload_type_id' => $consultationType->id,
        'day' => 'thu', 'time_start' => '08:00', 'time_end' => '09:00', 'is_on_site' => false,
    ];
    $this->postJson('/api/v1/workload-schedules', $consultation)->assertCreated();
    $first = $this->getJson("{$api}/schedule-versions")->assertOk()->assertJsonPath('data.0.status', 'draft')->json('data.0.id');
    $this->postJson("{$api}/schedule-versions/{$first}/publish")->assertNoContent();
    $published = $this->getJson("{$api}/schedule-versions/{$first}")->assertOk()->assertJsonPath('status', 'published');
    expect(acceptanceWorkload($published, $ana->id)['research_assessment']['status'])->toBe('exceeded');

    // Demo 8: real conflicts still block, in a new draft revision.
    $second = $this->postJson("{$api}/schedule-versions")->assertCreated()->json('id');
    $this->postJson('/api/v1/workload-schedules', [...$consultation, 'faculty_id' => $ben->id, 'day' => 'tue', 'time_start' => '10:30', 'time_end' => '11:30'])
        ->assertUnprocessable()->assertJsonValidationErrors('faculty_id');
    $this->postJson('/api/v1/workload-schedules', [...$consultation, 'faculty_id' => $ben->id, 'day' => 'mon', 'room_id' => $room->id, 'is_on_site' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('room_id');
    $this->postJson('/api/v1/workload-schedules', [
        ...$consultation, 'faculty_id' => $ben->id, 'day' => 'mon', 'workload_type_id' => $teachingType->id,
        'course_offering_id' => $securityOffering,
    ])->assertUnprocessable()->assertJsonValidationErrors('course_offering_id');
    $this->postJson('/api/v1/workload-schedules', [...$consultation, 'faculty_id' => $ben->id, 'day' => 'fri', 'time_start' => '08:00', 'time_end' => '09:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('faculty_id');

    // Demo 9: raising the research limit recalculates the draft; the teaching limit is untouched.
    $this->putJson("{$api}/workload-policies/{$instructor}", [...$instructorPolicy, 'research_limit' => 5])->assertCreated();
    $draft = $this->getJson("{$api}/schedule-versions/{$second}")->assertOk();
    expect(acceptanceWorkload($draft, $ana->id)['research_assessment']['status'])->toBe('normal')
        ->and(acceptanceWorkload($draft, $ana->id)['teaching_assessment']['status'])->toBe('exceeded')
        ->and((float) acceptanceWorkload($draft, $ana->id)['teaching_assessment']['limit'])->toBe(2.0);

    // Demo 10: the published snapshot keeps the policy it was published with.
    $kept = acceptanceWorkload($this->getJson("{$api}/schedule-versions/{$first}")->assertOk(), $ana->id);
    expect($kept['research_assessment']['status'])->toBe('exceeded')
        ->and((float) $kept['research_assessment']['limit'])->toBe(1.0);

    // Demo 11: faculty-only export of the published version, warnings included.
    $faculty = acceptanceWorkbook($this->get("{$api}/exports/faculty?".http_build_query(['faculty_ids' => [$ana->id, $ben->id]])), 'faculty-only');
    expect($faculty->getSheetNames())->toBe(['Ana Reyes', 'Ben Cruz', 'Workload summary']);
    $summary = $faculty->getSheetByName('Workload summary');

    // Demo 12: year-and-section export (BSIT third year).
    $sections = acceptanceWorkbook($this->get("{$api}/exports/sections?".http_build_query(['program_id' => $bsit->id, 'college_year' => 3])), 'bsit-3rd-year');
    expect($sections->getSheetNames())->toBe(['BSIT 3-F1']);

    // Demo 13: the complete workload workbook.
    $complete = acceptanceWorkbook($this->get("{$api}/exports/complete"), 'complete-workload');
    expect($complete->getSheetNames())->toBe(['Index', 'Ana Reyes', 'Ben Cruz', 'BSIT 3-F1', 'Faculty workload', 'Assignments']);

    // Demo 14: every workbook matches the stored data of version 1 and the timetable layout.
    $anaSheet = $faculty->getSheetByName('Ana Reyes');
    expect($anaSheet->getCell('A4')->getValue())->toBe('1st Semester, A.Y. 2026-2027 · Schedule version 1 (published)')
        ->and($anaSheet->getCell('B6')->getValue())->toBe('MONDAY')
        ->and($anaSheet->getCell('B7')->getValue())->toBe("IT 301\nWeb Systems\nBSIT 3-F1")
        ->and($anaSheet->getCell('C7')->getValue())->toBe('CL 1')
        ->and(array_keys($anaSheet->getMergeCells()))->toContain('B7:B9', 'F7:F9', 'H20:H25')
        ->and($anaSheet->getCell('H20')->getValue())->toBe("RESEARCH\nCapstone advising")
        ->and([$summary->getCell('D4')->getValue(), $summary->getCell('E4')->getValue()])->toEqual([3, 2])
        ->and($summary->getCell('H4')->getValue())->toBe('Warning: exceeds limit by 1.00 credits')
        ->and($summary->getCell('H5')->getValue())->toBe('Warning: exceeds limit by 3.50 credits')
        ->and($summary->getCell('I5')->getValue())->toBe('Unscheduled credit: Ethics review (1.50)')
        ->and($summary->getCell('H6')->getValue())->toBe('Within limit');

    $sectionSheet = $sections->getSheetByName('BSIT 3-F1');
    expect($sectionSheet->getCell('D12')->getValue())->toBe("IT 302\nSecurity\nBen Cruz")
        ->and([$sectionSheet->getCell('A30')->getValue(), $sectionSheet->getCell('A31')->getValue(), $sectionSheet->getCell('A32')->getValue()])
        ->toBe(['IT 301', 'IT 302', 'TOTAL'])
        ->and($sectionSheet->getCell('H32')->getValue())->toEqual(5);

    $assignments = collect(array_slice($complete->getSheetByName('Assignments')->toArray(null, false, false), 3));
    $snapshot = $this->getJson("{$api}/schedule-versions/{$first}")->json('snapshot');
    expect($assignments)->toHaveCount(count($snapshot['entries']) + 1) // + the one research block
        ->and($assignments->sum(fn (array $row): float => (float) $row[10]))->toEqual(5.0)
        ->and($assignments->where(5, 'Teaching')->sum(3))->toEqual(240)
        ->and($assignments->where(5, 'Research')->sum(3))->toEqual(180)
        ->and($complete->getSheetByName('Index')->getCell('A3')->getValue())->toBe('Schedule version 1 · Published '.$published->json('published_at'));

    // Demo 15: archive the term; history stays readable and exportable, edits are refused.
    $this->postJson("{$api}/archive")->assertOk();
    $this->getJson("{$api}/schedule-versions/{$first}")->assertOk()->assertJsonPath('status', 'published')
        ->assertJsonCount(count($snapshot['entries']), 'snapshot.entries');
    acceptanceWorkbook($this->get("{$api}/exports/complete?version={$first}"), 'complete-after-archive');
    $this->postJson('/api/v1/workload-schedules', [...$consultation, 'day' => 'fri'])
        ->assertUnprocessable()->assertJsonValidationErrors('academic_term_id');
    $this->putJson("{$api}/workload-policies/{$instructor}", $instructorPolicy)->assertUnprocessable();
});
