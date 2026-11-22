<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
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

    $this->bsit = Program::factory()->create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
    $bscs = Program::factory()->create(['code' => 'BSCS', 'name' => 'BS Computer Science']);
    $this->f2 = exportSection($this->term, $this->bsit, 3, 'F2', 2);
    $this->f1 = exportSection($this->term, $this->bsit, 3, 'F1', 1);
    $this->second = exportSection($this->term, $this->bsit, 2, 'F1', 1);
    $this->cs = exportSection($this->term, $bscs, 3, 'F1', 1);

    $web = Course::factory()->create(['course_code' => 'IT 301', 'course_description' => 'Web Systems', 'units' => 3]);
    $security = Course::factory()->create(['course_code' => 'IT 302', 'course_description' => 'Security', 'units' => 2]);

    $webF1 = exportOffering($this->term, $web, $this->f1);
    exportMeeting($webF1, $this->ana, 'mon', '07:30:00', '09:00:00');
    exportMeeting($webF1, $this->ana, 'wed', '07:30:00', '09:00:00');
    exportMeeting(exportOffering($this->term, $security, $this->f1), $this->ben, 'tue', '10:00:00', '11:00:00');
    exportMeeting(exportOffering($this->term, $security, $this->f2), $this->ben, 'thu', '13:00:00', '14:00:00');
    exportMeeting(exportOffering($this->term, $web, $this->cs), $this->ana, 'fri', '13:00:00', '14:30:00');

    $research = DB::table('research_activities')->insertGetId([
        'academic_term_id' => $this->term->id, 'faculty_id' => $this->ana->id,
        'title' => 'Capstone advising', 'credited_workload' => 3, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('research_blocks')->insert([
        'research_activity_id' => $research, 'day' => 'mon', 'time_start' => '13:00:00', 'time_end' => '15:00:00',
    ]);

    $this->url = "/api/v1/academic-terms/{$this->term->id}/exports/sections";
});

function exportSection(AcademicTerm $term, Program $program, int $year, string $code, int $number): CollegeSection
{
    return CollegeSection::factory()->create([
        'academic_term_id' => $term->id, 'program_id' => $program->id, 'college_year' => $year,
        'section_code' => $code, 'section_number' => $number, 'student_quantity' => 40,
    ]);
}

function exportOffering(AcademicTerm $term, Course $course, CollegeSection $section): CourseOffering
{
    return CourseOffering::factory()->create([
        'academic_term_id' => $term->id, 'course_id' => $course->id, 'college_section_id' => $section->id,
    ]);
}

function exportMeeting(CourseOffering $offering, User $faculty, string $day, string $start, string $end): void
{
    WorkloadSchedule::factory()->create([
        'academic_term_id' => $offering->academic_term_id, 'faculty_id' => $faculty->id,
        'course_offering_id' => $offering->id, 'course_id' => $offering->course_id,
        'room_id' => Room::factory()->create(['name' => 'CL 1'])->id,
        'day' => $day, 'time_start' => $start, 'time_end' => $end,
    ]);
}

function sectionExportDraft(AcademicTerm $term, User $registrar): int
{
    Sanctum::actingAs($registrar);

    return test()->postJson("/api/v1/academic-terms/{$term->id}/schedule-versions")->assertCreated()->json('id');
}

function sectionWorkbook(TestResponse $response): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'sections').'.xlsx';
    file_put_contents($path, $response->streamedContent());
    $workbook = IOFactory::load($path);
    unlink($path);

    return $workbook;
}

test('a program and year export only that year\'s sections, one sheet each', function (): void {
    $draft = sectionExportDraft($this->term, $this->registrar);

    $response = $this->get($this->url.'?'.http_build_query(['version' => $draft, 'program_id' => $this->bsit->id, 'college_year' => 3]))
        ->assertOk()
        ->assertDownload('section-timetables-2026-2027-semester-1-v1.xlsx');
    $workbook = sectionWorkbook($response);

    expect($workbook->getSheetNames())->toBe(['BSIT 3-F1', 'BSIT 3-F2']);

    $sheet = $workbook->getSheetByName('BSIT 3-F1');
    expect($sheet->getCell('A1')->getValue())->toBe('CLASS SCHEDULE')
        ->and($sheet->getCell('A2')->getValue())->toBe('BSIT 3-F1')
        ->and($sheet->getCell('A3')->getValue())->toBe('BS Information Technology · 40 students')
        ->and($sheet->getCell('A4')->getValue())->toBe('1st Semester, A.Y. 2026-2027 · Schedule version 1 (draft)')
        ->and($sheet->getCell('B7')->getValue())->toBe("IT 301\nWeb Systems\nAna Reyes")
        ->and($sheet->getCell('C7')->getValue())->toBe('CL 1')
        ->and($sheet->getCell('F7')->getValue())->toBe("IT 301\nWeb Systems\nAna Reyes")
        ->and($sheet->getCell('D12')->getValue())->toBe("IT 302\nSecurity\nBen Cruz")
        // Summary under the grid: each offering once, units 3 + 2 even though IT 301 meets twice.
        ->and($sheet->getCell('A29')->getValue())->toBe('COURSE CODE')
        ->and([$sheet->getCell('A30')->getValue(), $sheet->getCell('H30')->getValue(), $sheet->getCell('I30')->getValue()])->toEqual(['IT 301', 3, 'Ana Reyes'])
        ->and([$sheet->getCell('A31')->getValue(), $sheet->getCell('I31')->getValue()])->toBe(['IT 302', 'Ben Cruz'])
        ->and($sheet->getCell('A32')->getValue())->toBe('TOTAL')
        ->and($sheet->getCell('H32')->getValue())->toEqual(5);

    $everything = collect($workbook->getAllSheets())->flatMap(fn ($s) => $s->toArray(null, false, false))->flatten()->filter()->implode('|');
    expect($everything)->not->toContain('RESEARCH')
        ->and($everything)->not->toContain('Capstone')
        ->and($everything)->not->toContain('BSCS');
});

test('picked sections export only those sections', function (): void {
    $draft = sectionExportDraft($this->term, $this->registrar);

    $workbook = sectionWorkbook($this->get($this->url.'?'.http_build_query(['version' => $draft, 'section_ids' => [$this->second->id]]))->assertOk());

    expect($workbook->getSheetNames())->toBe(['BSIT 2-F1'])
        ->and($workbook->getSheetByName('BSIT 2-F1')->getCell('A30')->getValue())->toBe('TOTAL')
        ->and($workbook->getSheetByName('BSIT 2-F1')->getCell('H30')->getValue())->toEqual(0);
});

test('section export validates the selection', function (): void {
    Sanctum::actingAs($this->registrar);
    $otherTerm = exportSection(AcademicTerm::factory()->create(), $this->bsit, 3, 'F9', 9);

    $this->getJson($this->url)->assertUnprocessable()->assertJsonValidationErrors(['section_ids' => 'Pick sections, a program or a year level.']);
    $this->getJson($this->url.'?'.http_build_query(['section_ids' => [$otherTerm->id]]))
        ->assertUnprocessable()->assertJsonValidationErrors('section_ids.0');
    $this->getJson("{$this->url}?college_year=3")
        ->assertUnprocessable()->assertJsonValidationErrors(['version' => 'This term has no published schedule yet.']);

    $draft = sectionExportDraft($this->term, $this->registrar);
    $this->getJson($this->url.'?'.http_build_query(['version' => $draft, 'program_id' => $this->bsit->id, 'college_year' => 4]))
        ->assertUnprocessable()->assertJsonValidationErrors(['section_ids' => 'No sections of this term match the selection.']);
});

test('the dean may export sections but professors may not', function (): void {
    $draft = sectionExportDraft($this->term, $this->registrar);
    $query = '?'.http_build_query(['version' => $draft, 'college_year' => 3]);

    Sanctum::actingAs(User::factory()->create()->assignRole('dean'));
    expect(sectionWorkbook($this->get($this->url.$query)->assertOk())->getSheetNames())
        ->toBe(['BSCS 3-F1', 'BSIT 3-F1', 'BSIT 3-F2']);

    Sanctum::actingAs($this->ben);
    $this->getJson($this->url.$query)->assertForbidden();
});
