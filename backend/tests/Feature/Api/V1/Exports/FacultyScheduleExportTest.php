<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\Room;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Services\ScheduleVersions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->registrar = User::factory()->create()->assignRole('registrar');
    $this->ana = User::factory()->create(['name' => 'Ana Reyes'])->assignRole('professor');
    $this->ben = User::factory()->create(['name' => 'Ben Cruz'])->assignRole('professor');
    $this->term = AcademicTerm::factory()->create(['academic_year' => '2026-2027', 'semester' => 1]);

    $designation = FacultyDesignation::factory()->create(['name' => 'Instructor I']);
    DB::table('faculty_designation_assignments')->insert([
        'faculty_id' => $this->ana->id, 'academic_term_id' => $this->term->id,
        'faculty_designation_id' => $designation->id, 'designation_name' => 'Instructor I',
    ]);
    DB::table('workload_policy_revisions')->insert([
        'academic_term_id' => $this->term->id, 'faculty_designation_id' => $designation->id,
        'changed_by' => $this->registrar->id, 'teaching_limit' => 18, 'research_limit' => 1,
        'teaching_unit' => 'credits', 'research_unit' => 'credits', 'created_at' => now(),
    ]);

    $scheduled = DB::table('research_activities')->insertGetId([
        'academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id,
        'title' => 'Capstone advising', 'credited_workload' => 3, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('research_blocks')->insert([
        'research_activity_id' => $scheduled, 'day' => 'thu', 'time_start' => '14:00:00', 'time_end' => '17:00:00',
    ]);
    DB::table('research_activities')->insert([
        'academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id,
        'title' => 'Ethics review', 'credited_workload' => 1.5, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->anaOffering = scheduleTeaching($this->term, $this->ana, 'mon', '07:30:00', '09:00:00');
    $this->benOffering = scheduleTeaching($this->term, $this->ben, 'tue', '10:00:00', '11:00:00');

    $this->url = "/api/v1/academic-terms/{$this->term->id}/exports/faculty";
});

function scheduleTeaching(AcademicTerm $term, User $faculty, string $day, string $start, string $end): CourseOffering
{
    $offering = CourseOffering::factory()->create(['academic_term_id' => $term->id]);
    WorkloadSchedule::factory()->create([
        'academic_term_id' => $term->id, 'faculty_id' => $faculty->id,
        'course_offering_id' => $offering->id, 'course_id' => $offering->course_id,
        'room_id' => Room::factory()->create(['name' => 'CL 1'])->id,
        'day' => $day, 'time_start' => $start, 'time_end' => $end,
    ]);

    return $offering;
}

function startDraft(AcademicTerm $term, User $registrar): int
{
    Sanctum::actingAs($registrar);

    return test()->postJson("/api/v1/academic-terms/{$term->id}/schedule-versions")->assertCreated()->json('id');
}

function workbookFrom(TestResponse $response): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
    file_put_contents($path, $response->streamedContent());
    $workbook = IOFactory::load($path);
    unlink($path);

    return $workbook;
}

test('an exporter gets one timetable per selected faculty plus a workload summary', function (): void {
    $draft = startDraft($this->term, $this->registrar);

    $response = $this->get($this->url.'?'.http_build_query(['version' => $draft, 'faculty_ids' => [$this->ana->id]]))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload('faculty-timetables-2026-2027-semester-1-v1.xlsx');
    $workbook = workbookFrom($response);

    expect($workbook->getSheetNames())->toBe(['Ana Reyes', 'Workload summary']);

    $sheet = $workbook->getSheetByName('Ana Reyes');
    $course = $this->anaOffering->course;
    expect($sheet->getCell('A1')->getValue())->toBe('FACULTY SCHEDULE')
        ->and($sheet->getCell('A3')->getValue())->toBe('Designation: Instructor I')
        ->and($sheet->getCell('A4')->getValue())->toBe('1st Semester, A.Y. 2026-2027 · Schedule version 1 (draft)')
        ->and($sheet->getCell('B7')->getValue())->toStartWith($course->course_code)
        ->and($sheet->getCell('B7')->getValue())->toContain($this->anaOffering->collegeSection->label)
        ->and($sheet->getCell('C7')->getValue())->toBe('CL 1')
        ->and(array_keys($sheet->getMergeCells()))->toContain('B7:B9', 'H20:H25')
        ->and($sheet->getCell('H20')->getValue())->toBe("RESEARCH\nCapstone advising")
        ->and($sheet->getCell('A30')->getValue())->toBe($course->course_code)
        ->and($sheet->getCell('I30')->getValue())->toBe($this->anaOffering->collegeSection->label);

    $summary = $workbook->getSheetByName('Workload summary');
    expect($summary->getCell('A4')->getValue())->toBe('Ana Reyes')
        ->and($summary->getCell('B4')->getValue())->toBe('Instructor I')
        ->and($summary->getCell('H4')->getValue())->toBe('Teaching formula not configured')
        ->and($summary->getCell('C5')->getValue())->toBe('Research')
        ->and($summary->getCell('D5')->getValue())->toEqual(4.5)
        ->and($summary->getCell('F5')->getValue())->toEqual(3.5)
        ->and($summary->getCell('H5')->getValue())->toBe('Warning: exceeds limit by 3.50 credits')
        ->and($summary->getCell('I5')->getValue())->toBe('Unscheduled credit: Ethics review (1.50)');

    $everything = collect($workbook->getAllSheets())->flatMap(fn ($s) => $s->toArray(null, false, false))->flatten()->filter()->implode('|');
    expect($everything)->not->toContain('Ben Cruz');
});

test('faculty without designation or policy are reported, not treated as zero', function (): void {
    $draft = startDraft($this->term, $this->registrar);

    $summary = workbookFrom($this->get($this->url.'?'.http_build_query(['version' => $draft, 'faculty_ids' => [$this->ben->id, $this->ana->id]]))->assertOk())
        ->getSheetByName('Workload summary');

    // Sorted by name: Ana (rows 4-5), Ben (rows 6-7).
    expect($summary->getCell('A6')->getValue())->toBe('Ben Cruz')
        ->and($summary->getCell('B6')->getValue())->toBe('Not assigned')
        ->and($summary->getCell('H6')->getValue())->toBe('No designation for this term')
        ->and($summary->getCell('H7')->getValue())->toBe('No designation for this term');
});

test('faculty export validates the selection', function (): void {
    Sanctum::actingAs($this->registrar);

    $this->getJson($this->url)->assertUnprocessable()->assertJsonValidationErrors('faculty_ids');
    $this->getJson($this->url.'?'.http_build_query(['faculty_ids' => [999999]]))->assertUnprocessable()->assertJsonValidationErrors('faculty_ids.0');
    $this->getJson($this->url.'?'.http_build_query(['faculty_ids' => [$this->ana->id]]))
        ->assertUnprocessable()->assertJsonValidationErrors(['version' => 'This term has no published schedule yet.']);
});

test('faculty self-service exports only their own released timetable', function (): void {
    $draft = startDraft($this->term, $this->registrar);
    Sanctum::actingAs($this->ben);

    $this->getJson($this->url)->assertUnprocessable()->assertJsonValidationErrors('version');
    $this->getJson("{$this->url}?version={$draft}")->assertUnprocessable()->assertJsonValidationErrors('version');
    $this->getJson($this->url.'?'.http_build_query(['faculty_ids' => [$this->ana->id]]))->assertForbidden();
    $this->getJson($this->url.'?'.http_build_query(['faculty_ids' => [$this->ben->id, $this->ana->id]]))->assertForbidden();

    ScheduleVersions::forTerm($this->term->id)->where('id', $draft)->update([
        'status' => 'published', 'published_at' => now(), 'published_by' => $this->registrar->id,
        'snapshot' => json_encode(ScheduleVersions::snapshot($this->term->id, validate: false), JSON_THROW_ON_ERROR),
    ]);

    $workbook = workbookFrom($this->get($this->url)->assertOk());
    expect($workbook->getSheetNames())->toBe(['Ben Cruz', 'Workload summary'])
        ->and($workbook->getSheetByName('Ben Cruz')->getCell('A4')->getValue())->toEndWith('(published)');
});

test('the dean may export but users without export abilities may not', function (): void {
    $draft = startDraft($this->term, $this->registrar);
    $query = '?'.http_build_query(['version' => $draft, 'faculty_ids' => [$this->ana->id]]);

    Sanctum::actingAs(User::factory()->create()->assignRole('dean'));
    $this->get($this->url.$query)->assertOk();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson($this->url.$query)->assertForbidden();
});
