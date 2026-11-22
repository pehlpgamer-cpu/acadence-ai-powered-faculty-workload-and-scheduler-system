<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\Program;
use App\Models\Room;
use App\Models\User;
use App\Models\WorkloadSchedule;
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
    $research = DB::table('research_activities')->insertGetId([
        'academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id,
        'title' => 'Capstone advising', 'credited_workload' => 3, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('research_blocks')->insert([
        'research_activity_id' => $research, 'day' => 'thu', 'time_start' => '14:00:00', 'time_end' => '17:00:00',
    ]);

    $bsit = Program::factory()->create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
    $f1 = completeSection($this->term, $bsit, 'F1');
    $f2 = completeSection($this->term, $bsit, 'F2');
    $web = Course::factory()->create(['course_code' => 'IT 301', 'course_description' => 'Web Systems', 'units' => 3]);
    $security = Course::factory()->create(['course_code' => 'IT 302', 'course_description' => 'Security', 'units' => 2]);

    $webF1 = completeOffering($this->term, $web, $f1);
    completeMeeting($webF1, $this->ana, 'mon', '07:30:00', '09:00:00');
    completeMeeting($webF1, $this->ana, 'wed', '07:30:00', '09:00:00');
    completeMeeting(completeOffering($this->term, $security, $f2), $this->ben, 'tue', '10:00:00', '11:00:00');

    $this->url = "/api/v1/academic-terms/{$this->term->id}/exports/complete";
});

function completeSection(AcademicTerm $term, Program $program, string $code): CollegeSection
{
    return CollegeSection::factory()->create([
        'academic_term_id' => $term->id, 'program_id' => $program->id, 'college_year' => 3,
        'section_code' => $code, 'section_number' => (int) substr($code, 1), 'student_quantity' => 40,
    ]);
}

function completeOffering(AcademicTerm $term, Course $course, CollegeSection $section): CourseOffering
{
    return CourseOffering::factory()->create([
        'academic_term_id' => $term->id, 'course_id' => $course->id, 'college_section_id' => $section->id,
    ]);
}

function completeMeeting(CourseOffering $offering, User $faculty, string $day, string $start, string $end): void
{
    WorkloadSchedule::factory()->create([
        'academic_term_id' => $offering->academic_term_id, 'faculty_id' => $faculty->id,
        'course_offering_id' => $offering->id, 'course_id' => $offering->course_id,
        'room_id' => Room::factory()->create(['name' => 'CL 1'])->id,
        'day' => $day, 'time_start' => $start, 'time_end' => $end,
    ]);
}

function completeDraft(AcademicTerm $term, User $registrar): int
{
    Sanctum::actingAs($registrar);

    return test()->postJson("/api/v1/academic-terms/{$term->id}/schedule-versions")->assertCreated()->json('id');
}

function completeWorkbook(TestResponse $response): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'complete').'.xlsx';
    file_put_contents($path, $response->streamedContent());
    $workbook = IOFactory::load($path);
    unlink($path);

    return $workbook;
}

test('the complete workbook holds an index, every timetable and both summary sheets', function (): void {
    $draft = completeDraft($this->term, $this->registrar);

    $workbook = completeWorkbook($this->get("{$this->url}?version={$draft}")
        ->assertOk()
        ->assertDownload('complete-workload-schedule-2026-2027-semester-1-v1.xlsx'));

    expect($workbook->getSheetNames())->toBe([
        'Index', 'Ana Reyes', 'Ben Cruz', 'BSIT 3-F1', 'BSIT 3-F2', 'Faculty workload', 'Assignments',
    ]);

    $index = $workbook->getSheetByName('Index');
    expect($index->getCell('A1')->getValue())->toBe('COMPLETE WORKLOAD SCHEDULE')
        ->and($index->getCell('A2')->getValue())->toBe('1st Semester, A.Y. 2026-2027')
        ->and($index->getCell('A3')->getValue())->toBe('Schedule version 1 · Draft (not published)')
        ->and($index->getCell('A4')->getValue())->toStartWith('Exported '.now()->format('Y-m-d'))
        ->and($index->getCell('D6')->getValue())->toBe('SHEET')
        ->and($index->getCell('B7')->getValue())->toBe('Faculty workload')
        ->and($index->getCell('D7')->getHyperlink()->getUrl())->toBe("sheet://'Faculty workload'!A1")
        ->and([$index->getCell('A9')->getValue(), $index->getCell('B9')->getValue(), $index->getCell('C9')->getValue()])
        ->toBe(['Faculty', 'Ana Reyes', 'Instructor I'])
        ->and($index->getCell('C10')->getValue())->toBe('No designation')
        ->and($index->getCell('D11')->getHyperlink()->getUrl())->toBe("sheet://'BSIT 3-F1'!A1")
        ->and($index->getCell('C11')->getValue())->toBe('BS Information Technology · 40 students');

    $workload = $workbook->getSheetByName('Faculty workload');
    expect($workload->getCell('A4')->getValue())->toBe('Ana Reyes')
        ->and($workload->getCell('H5')->getValue())->toBe('Warning: exceeds limit by 2.00 credits')
        ->and($workload->getCell('A6')->getValue())->toBe('Ben Cruz')
        ->and($workload->getAutoFilter()->getRange())->toBe('A3:I7');
});

test('the assignment sheet lists every meeting once and counts each offering\'s units once', function (): void {
    $draft = completeDraft($this->term, $this->registrar);
    $sheet = completeWorkbook($this->get("{$this->url}?version={$draft}")->assertOk())->getSheetByName('Assignments');

    $rows = array_slice($sheet->toArray(null, false, false), 3, 4);
    expect(array_map(fn (array $row): array => [$row[0], $row[1], $row[3], $row[4], $row[5], $row[6]], $rows))->toEqual([
        ['MONDAY', '07:30', 90, 'Ana Reyes', 'Teaching', 'IT 301'],
        ['TUESDAY', '10:00', 60, 'Ben Cruz', 'Teaching', 'IT 302'],
        ['WEDNESDAY', '07:30', 90, 'Ana Reyes', 'Teaching', 'IT 301'],
        ['THURSDAY', '14:00', 180, 'Ana Reyes', 'Research', ''],
    ])
        ->and($rows[3][7])->toBe('Capstone advising')
        ->and(array_sum(array_map(fn (array $row): float => (float) $row[10], $rows)))->toEqual(5.0)
        ->and($sheet->getAutoFilter()->getRange())->toBe('A3:K7');
});

test('complete export needs a version and the complete-export permission', function (): void {
    Sanctum::actingAs($this->registrar);
    $this->getJson($this->url)->assertUnprocessable()->assertJsonValidationErrors(['version' => 'This term has no published schedule yet.']);

    $draft = completeDraft($this->term, $this->registrar);

    Sanctum::actingAs(User::factory()->create()->assignRole('dean'));
    $this->get("{$this->url}?version={$draft}")->assertOk();

    Sanctum::actingAs($this->ana);
    $this->getJson("{$this->url}?version={$draft}")->assertForbidden();
});
