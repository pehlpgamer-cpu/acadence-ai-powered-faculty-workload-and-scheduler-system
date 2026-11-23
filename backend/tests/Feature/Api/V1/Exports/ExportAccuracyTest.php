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
use App\Services\ScheduleVersions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/*
 * Accuracy checks across the three export scopes: the right version, separate units /
 * contact time / teaching credit / research credit, warnings that never block, and
 * workbooks that stay valid for empty terms, many sections and awkward names.
 */

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->registrar = User::factory()->create()->assignRole('registrar');
    $this->ana = User::factory()->create(['name' => 'Ana Reyes'])->assignRole('professor');
    $this->term = AcademicTerm::factory()->create(['academic_year' => '2026-2027', 'semester' => 1]);
    $this->bsit = Program::factory()->create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
    $this->section = accSection($this->term, $this->bsit, 3, 'F1', 1);
    $this->course = Course::factory()->create(['course_code' => 'IT 301', 'course_description' => 'Web Systems', 'units' => 3]);

    $designation = FacultyDesignation::factory()->create(['name' => 'Instructor I']);
    DB::table('faculty_designation_assignments')->insert([
        'faculty_id' => $this->ana->id, 'academic_term_id' => $this->term->id,
        'faculty_designation_id' => $designation->id, 'designation_name' => 'Instructor I',
    ]);
    // One teaching credit per scheduled hour; deliberately low limits so both areas overload.
    DB::table('workload_policy_revisions')->insert([
        'academic_term_id' => $this->term->id, 'faculty_designation_id' => $designation->id,
        'changed_by' => $this->registrar->id, 'teaching_limit' => 2, 'research_limit' => 1,
        'teaching_unit' => 'credits', 'research_unit' => 'credits',
        'teaching_per_scheduled_hour' => 1, 'created_at' => now(),
    ]);

    $offering = CourseOffering::factory()->create([
        'academic_term_id' => $this->term->id, 'course_id' => $this->course->id, 'college_section_id' => $this->section->id,
    ]);
    $this->monday = accMeeting($offering, $this->ana, 'mon', '07:30:00', '09:00:00');
    accMeeting($offering, $this->ana, 'wed', '07:30:00', '09:00:00');

    accResearch($this->term, $this->ana, 'Capstone advising', 3, [['thu', '14:00:00', '17:00:00'], ['fri', '08:00:00', '09:00:00']]);
    accResearch($this->term, $this->ana, 'Thesis panel', 1, [['tue', '13:00:00', '14:00:00']]);
    accResearch($this->term, $this->ana, 'Ethics review', 1.5, []);

    $this->base = "/api/v1/academic-terms/{$this->term->id}/exports";
});

function accSection(AcademicTerm $term, Program $program, int $year, string $code, int $number): CollegeSection
{
    return CollegeSection::factory()->create([
        'academic_term_id' => $term->id, 'program_id' => $program->id, 'college_year' => $year,
        'section_code' => $code, 'section_number' => $number, 'student_quantity' => 40,
    ]);
}

function accMeeting(CourseOffering $offering, User $faculty, string $day, string $start, string $end): WorkloadSchedule
{
    return WorkloadSchedule::factory()->create([
        'academic_term_id' => $offering->academic_term_id, 'faculty_id' => $faculty->id,
        'course_offering_id' => $offering->id, 'course_id' => $offering->course_id,
        'room_id' => Room::factory()->create(['name' => 'CL 1'])->id,
        'day' => $day, 'time_start' => $start, 'time_end' => $end,
    ]);
}

/** @param  list<array{string, string, string}>  $blocks */
function accResearch(AcademicTerm $term, User $faculty, string $title, float $credit, array $blocks): void
{
    $id = DB::table('research_activities')->insertGetId([
        'academic_term_id' => $term->id, 'faculty_id' => $faculty->id,
        'title' => $title, 'credited_workload' => $credit, 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ($blocks as [$day, $start, $end]) {
        DB::table('research_blocks')->insert(['research_activity_id' => $id, 'day' => $day, 'time_start' => $start, 'time_end' => $end]);
    }
}

function accDraft(AcademicTerm $term, User $registrar): int
{
    Sanctum::actingAs($registrar);

    return test()->postJson("/api/v1/academic-terms/{$term->id}/schedule-versions")->assertCreated()->json('id');
}

function accPublish(AcademicTerm $term, int $version, User $registrar): void
{
    ScheduleVersions::forTerm($term->id)->where('id', $version)->update([
        'status' => 'published', 'published_at' => now(), 'published_by' => $registrar->id,
        'snapshot' => json_encode(ScheduleVersions::snapshot($term->id, validate: false), JSON_THROW_ON_ERROR),
    ]);
}

function accWorkbook(TestResponse $response): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'accuracy').'.xlsx';
    file_put_contents($path, $response->assertOk()->streamedContent());
    $workbook = IOFactory::load($path);
    unlink($path);

    return $workbook;
}

test('units, contact time, teaching credit and research credit are reported separately, and overload never blocks', function (): void {
    $draft = accDraft($this->term, $this->registrar);
    $workbook = accWorkbook($this->get("{$this->base}/complete?version={$draft}"));

    // Teaching credit: 3 scheduled hours x 1 credit = 3.00 against a limit of 2.
    // Research credit: 3 + 1 + 1.5 = 5.5, counted once per activity however many blocks it has.
    $workload = $workbook->getSheetByName('Faculty workload');
    expect([$workload->getCell('D4')->getValue(), $workload->getCell('E4')->getValue(), $workload->getCell('F4')->getValue()])->toEqual([3, 2, 1])
        ->and($workload->getCell('H4')->getValue())->toBe('Warning: exceeds limit by 1.00 credits')
        ->and([$workload->getCell('D5')->getValue(), $workload->getCell('F5')->getValue()])->toEqual([5.5, 4.5])
        ->and($workload->getCell('H5')->getValue())->toBe('Warning: exceeds limit by 4.50 credits')
        ->and($workload->getCell('I5')->getValue())->toBe('Unscheduled credit: Ethics review (1.50)');

    // Contact time: minutes per meeting; units once per offering.
    $rows = collect(array_slice($workbook->getSheetByName('Assignments')->toArray(null, false, false), 3));
    $teaching = $rows->where(5, 'Teaching');
    $research = $rows->where(5, 'Research');
    expect($teaching)->toHaveCount(2)
        ->and($teaching->sum(3))->toEqual(180)
        ->and($teaching->sum(fn (array $row): float => (float) $row[10]))->toEqual(3.0)
        ->and($research)->toHaveCount(3)
        ->and($research->sum(3))->toEqual(300)
        ->and($research->sum(fn (array $row): float => (float) $row[10]))->toEqual(0.0);

    expect($workbook->getSheetByName('BSIT 3-F1')->getCell('A31')->getValue())->toBe('TOTAL')
        ->and($workbook->getSheetByName('BSIT 3-F1')->getCell('H31')->getValue())->toEqual(3);

    // Each research activity keeps its own colour on the faculty timetable, across all its blocks.
    $sheet = $workbook->getSheetByName('Ana Reyes');
    $fill = fn (string $cell): string => $sheet->getStyle($cell)->getFill()->getStartColor()->getARGB();
    expect($sheet->getCell('H20')->getValue())->toBe("RESEARCH\nCapstone advising")
        ->and($sheet->getCell('J8')->getValue())->toStartWith('RESEARCH')
        ->and($fill('H20'))->toBe($fill('J8'))
        ->and($sheet->getCell('D18')->getValue())->toStartWith('RESEARCH')
        ->and($fill('D18'))->not->toBe($fill('H20'));
});

test('exports follow the selected schedule version, not later edits', function (): void {
    $first = accDraft($this->term, $this->registrar);
    accPublish($this->term, $first, $this->registrar);

    $this->monday->update(['day' => 'tue']);
    $this->course->update(['course_description' => 'Web Systems Renamed']);
    $second = accDraft($this->term, $this->registrar);

    $query = fn (?int $version): string => "{$this->base}/faculty?".http_build_query(array_filter(['version' => $version, 'faculty_ids' => [$this->ana->id]]));

    $published = accWorkbook($this->get($query(null)))->getSheetByName('Ana Reyes');
    expect($published->getCell('A4')->getValue())->toEndWith('Schedule version 1 (published)')
        ->and($published->getCell('B7')->getValue())->toBe("IT 301\nWeb Systems\nBSIT 3-F1")
        ->and($published->getCell('D7')->getValue())->toBeNull();

    $draft = accWorkbook($this->get($query($second)))->getSheetByName('Ana Reyes');
    expect($draft->getCell('A4')->getValue())->toEndWith('Schedule version 2 (draft)')
        ->and($draft->getCell('B7')->getValue())->toBeNull()
        ->and($draft->getCell('D7')->getValue())->toBe("IT 301\nWeb Systems Renamed\nBSIT 3-F1");
});

test('an empty term still exports valid workbooks in every scope', function (): void {
    $empty = AcademicTerm::factory()->create();
    $section = accSection($empty, $this->bsit, 1, 'A1', 1);
    $ben = User::factory()->create(['name' => 'Ben Cruz'])->assignRole('professor');
    $draft = accDraft($empty, $this->registrar);
    $base = "/api/v1/academic-terms/{$empty->id}/exports";

    $complete = accWorkbook($this->get("{$base}/complete?version={$draft}"));
    expect($complete->getSheetNames())->toBe(['Index', 'BSIT 1-A1', 'Faculty workload', 'Assignments'])
        ->and($complete->getSheetByName('Assignments')->getAutoFilter()->getRange())->toBe('')
        ->and($complete->getSheetByName('BSIT 1-A1')->getCell('A30')->getValue())->toBe('TOTAL')
        ->and($complete->getSheetByName('BSIT 1-A1')->getCell('H30')->getValue())->toEqual(0);

    $faculty = accWorkbook($this->get("{$base}/faculty?".http_build_query(['version' => $draft, 'faculty_ids' => [$ben->id]])));
    expect($faculty->getSheetNames())->toBe(['Ben Cruz', 'Workload summary'])
        ->and($faculty->getSheetByName('Workload summary')->getCell('H4')->getValue())->toBe('No designation for this term');

    $sections = accWorkbook($this->get("{$base}/sections?".http_build_query(['version' => $draft, 'section_ids' => [$section->id]])));
    expect($sections->getSheetNames())->toBe(['BSIT 1-A1']);
});

test('many sections and clashing or awkward names still get unique, valid sheet names', function (): void {
    $sections = collect(range(1, 30))->map(fn (int $n): CollegeSection => accSection($this->term, $this->bsit, 1, "A{$n}", $n));
    $clash = User::factory()->create(['name' => 'BSIT 1-A1'])->assignRole('professor');
    $awkward = User::factory()->create(['name' => "Dr. J/K: O'Neil [Dept] of Information Technology Studies"])->assignRole('professor');
    $offering = CourseOffering::factory()->create([
        'academic_term_id' => $this->term->id, 'course_id' => $this->course->id, 'college_section_id' => $sections[0]->id,
    ]);
    accMeeting($offering, $clash, 'mon', '10:00:00', '11:00:00');
    accMeeting($offering, $awkward, 'tue', '10:00:00', '11:00:00');
    $draft = accDraft($this->term, $this->registrar);

    $workbook = accWorkbook($this->get("{$this->base}/complete?version={$draft}"));
    $names = $workbook->getSheetNames();

    // Index + 3 faculty + 31 sections + workload + assignments.
    expect($names)->toHaveCount(37)
        ->and(array_unique(array_map('mb_strtolower', $names)))->toHaveCount(37)
        ->and($names)->toContain('BSIT 1-A1', 'BSIT 1-A1 (2)');
    foreach ($names as $name) {
        expect(mb_strlen($name))->toBeLessThanOrEqual(31)
            ->and($name)->not->toMatch('/[\[\]:*?\/\\\\]/')
            ->and($name)->not->toStartWith("'")
            ->and($name)->not->toEndWith("'");
    }

    // The index links each section to the sheet it actually got.
    $index = $workbook->getSheetByName('Index');
    $links = [];
    foreach ($index->getRowIterator(7) as $row) {
        $cell = $index->getCell('D'.$row->getRowIndex());
        if ($cell->hasHyperlink()) {
            // PhpSpreadsheet cell handles are only valid until the next cell lookup.
            $target = $cell->getHyperlink()->getUrl();
            $links[$index->getCell('A'.$row->getRowIndex())->getValue().' '.$index->getCell('B'.$row->getRowIndex())->getValue()] = $target;
        }
    }
    expect($links['Section BSIT 1-A1'])->toBe("sheet://'BSIT 1-A1 (2)'!A1")
        ->and($links['Faculty BSIT 1-A1'])->toBe("sheet://'BSIT 1-A1'!A1");
});
