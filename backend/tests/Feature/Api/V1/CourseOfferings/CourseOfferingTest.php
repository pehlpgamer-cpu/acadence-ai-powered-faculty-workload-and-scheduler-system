<?php

declare(strict_types=1);

use App\Const\RoleRecords;
use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(RolePermissionSeeder::class);

    $registrar = User::factory()->create();
    $registrar->assignRole(RoleRecords::ROLES['registrar']['name']);
    Sanctum::actingAs($registrar);

    $this->term = AcademicTerm::factory()->create();
    $this->course = Course::factory()->create([
        'course_code' => 'IT 301',
        'lecture_minutes' => 120,
        'laboratory_minutes' => 180,
        'college_year' => 3,
    ]);
    $this->sectionA = CollegeSection::factory()->create([
        'academic_term_id' => $this->term->id, 'college_year' => 3, 'section_number' => 1, 'section_code' => 'F1',
    ]);
    $this->sectionB = CollegeSection::factory()->create([
        'academic_term_id' => $this->term->id, 'college_year' => 3, 'section_number' => 2, 'section_code' => 'F2',
    ]);
    $this->faculty = User::factory()->create();
    $this->lecture = WorkloadType::factory()->create(['type' => 'lecture']);
});

function offeringPayload(array $overrides = []): array
{
    return [
        'academic_term_id' => test()->term->id,
        'course_id' => test()->course->id,
        'college_section_id' => test()->sectionA->id,
        'exception_reason' => 'Off-cycle test offering.',
        ...$overrides,
    ];
}

function offeringsUri(string $query = ''): string
{
    return '/api/v1/course-offerings?filter[academic_term_id]='.test()->term->id.$query;
}

function entryPayload(?string $offeringId, string $day, string $start, string $end, array $overrides = []): array
{
    return [
        'academic_term_id' => test()->term->id,
        'course_offering_id' => $offeringId,
        'is_on_site' => false,
        'day' => $day,
        'time_start' => $start,
        'time_end' => $end,
        'workload_type_id' => test()->lecture->id,
        'faculty_id' => test()->faculty->id,
        'room_id' => null,
        ...$overrides,
    ];
}

test('PostgreSQL protects offering and workload references on direct writes', function (): void {
    $offering = CourseOffering::factory()->create(offeringPayload());
    $otherTerm = AcademicTerm::factory()->create();
    $otherCourse = Course::factory()->create();

    expect(fn () => DB::transaction(fn () => CourseOffering::factory()->create(offeringPayload())))
        ->toThrow(QueryException::class, 'offerings_active_section_course_v2_unique');
    expect(fn () => DB::transaction(fn () => DB::table('course_offerings')->insert(
        CourseOffering::factory()->make(offeringPayload(['academic_term_id' => $otherTerm->id, 'course_id' => $otherCourse->id]))->getAttributes()
            + ['id' => (string) \Illuminate\Support\Str::uuid()],
    )))->toThrow(QueryException::class, 'offerings_section_term_fk');
    expect(fn () => DB::transaction(fn () => DB::table('workload_schedules')->insert(
        WorkloadSchedule::factory()->make([
            'course_offering_id' => $offering->id,
            'academic_term_id' => $this->term->id,
            'course_id' => $otherCourse->id,
        ])->getAttributes() + ['id' => (string) \Illuminate\Support\Str::uuid()],
    )))->toThrow(QueryException::class, 'workload_offering_term_course_fk');

    $this->patchJson("/api/v1/college-sections/{$this->sectionA->id}", ['academic_term_id' => $otherTerm->id])
        ->assertUnprocessable()->assertJsonValidationErrors('academic_term_id');

    $offering->delete();
    expect(CourseOffering::factory()->create(offeringPayload())->id)->not->toBe($offering->id);
});

describe('one course, many sections', function (): void {
    test('schedules and totals stay separate per section', function (): void {
        $a = $this->postJson('/api/v1/course-offerings', offeringPayload())->assertCreated()->json('data.id');
        $b = $this->postJson('/api/v1/course-offerings', offeringPayload(['college_section_id' => $this->sectionB->id]))
            ->assertCreated()->json('data.id');

        $this->postJson('/api/v1/workload-schedules', entryPayload($a, 'mon', '08:00', '10:00'))->assertCreated();
        $this->postJson('/api/v1/workload-schedules', entryPayload($a, 'wed', '08:00', '11:00'))->assertCreated();
        $this->postJson('/api/v1/workload-schedules', entryPayload($b, 'tue', '13:00', '14:30'))->assertCreated();

        $rows = collect($this->getJson(offeringsUri())->assertOk()->assertJsonCount(2, 'data')->json('data'))->keyBy('id');

        expect($rows[$a]['scheduled_minutes'])->toBe(300)
            ->and($rows[$a]['required_minutes'])->toBe(300)
            ->and($rows[$a]['college_section']['label'])->toEndWith('3-F1')
            ->and($rows[$b]['scheduled_minutes'])->toBe(90)
            ->and($rows[$b]['required_minutes'])->toBe(300)
            ->and($rows[$b]['college_section']['label'])->toEndWith('3-F2');

        $entries = "/api/v1/workload-schedules?filter[academic_term_id]={$this->term->id}&filter[course_offering_id]=";
        $this->getJson($entries.$a)->assertOk()->assertJsonCount(2, 'data');
        $this->getJson($entries.$b)->assertOk()->assertJsonCount(1, 'data');
    });

    test('a schedule entry takes its course from the offering', function (): void {
        $offering = CourseOffering::factory()->create(offeringPayload());

        $id = $this->postJson('/api/v1/workload-schedules', [
            ...entryPayload($offering->id, 'mon', '08:00', '09:00'),
            'course_id' => Course::factory()->create()->id, // ignored: derived from the offering
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('workload_schedules', ['id' => $id, 'course_id' => $this->course->id]);

        $this->patchJson("/api/v1/workload-schedules/{$id}", ['course_offering_id' => null])->assertOk();
        $this->assertDatabaseHas('workload_schedules', ['id' => $id, 'course_offering_id' => null, 'course_id' => null]);
    });

    test('faculty eligibility stays separate from teaching assignments', function (): void {
        $offering = CourseOffering::factory()->create(offeringPayload());

        $this->postJson('/api/v1/workload-schedules', entryPayload($offering->id, 'mon', '08:00', '09:00'))->assertCreated();

        // Assigning someone to teach records no eligibility row, and needs none.
        $this->assertDatabaseCount('faculty_courses', 0);
    });
});

describe('offering rules', function (): void {
    test('a course is offered to a section only once per term', function (): void {
        $this->postJson('/api/v1/course-offerings', offeringPayload())->assertCreated();

        $this->postJson('/api/v1/course-offerings', offeringPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('course_id');
    });

    test('the section must belong to the offering term', function (): void {
        $elsewhere = CollegeSection::factory()->create();

        $this->postJson('/api/v1/course-offerings', offeringPayload(['college_section_id' => $elsewhere->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('college_section_id');
    });

    test('an offering never moves to another term', function (): void {
        $offering = CourseOffering::factory()->create(offeringPayload());

        $this->patchJson("/api/v1/course-offerings/{$offering->id}", [
            'academic_term_id' => AcademicTerm::factory()->create()->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('academic_term_id');
    });

    test('an unscheduled off-cycle offering can switch section with a reason', function (): void {
        $offering = CourseOffering::factory()->create(offeringPayload());

        $url = "/api/v1/course-offerings/{$offering->id}";
        $move = ['college_section_id' => $this->sectionB->id];
        $this->patchJson($url, $move)->assertUnprocessable()->assertJsonValidationErrors('exception_reason');
        $this->patchJson($url, $move + ['exception_reason' => 'Catch-up class moved to the other section.'])
            ->assertOk()
            ->assertJsonPath('data.attributes.college_section_id', $this->sectionB->id);
    });

    test('a scheduled offering keeps its course and section and cannot be deleted', function (): void {
        $offering = CourseOffering::factory()->create(offeringPayload());
        WorkloadSchedule::factory()->create([
            'academic_term_id' => $this->term->id,
            'course_offering_id' => $offering->id,
            'course_id' => $this->course->id,
        ]);

        $this->patchJson("/api/v1/course-offerings/{$offering->id}", ['college_section_id' => $this->sectionB->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('course_id');
        $this->deleteJson("/api/v1/course-offerings/{$offering->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'This offering has schedule entries. Remove them first.');

        $this->assertDatabaseHas('course_offerings', ['id' => $offering->id, 'college_section_id' => $this->sectionA->id, 'deleted_at' => null]);
    });

    test('schedule entries cannot point at an offering from another term', function (): void {
        $foreign = CourseOffering::factory()->create();

        $this->postJson('/api/v1/workload-schedules', entryPayload($foreign->id, 'mon', '08:00', '09:00'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('course_offering_id');
    });

    test('a section with offerings cannot be deleted', function (): void {
        CourseOffering::factory()->create(offeringPayload());

        $this->deleteJson("/api/v1/college-sections/{$this->sectionA->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'This section has course offerings. Remove them first.');
    });
});

describe('archived terms', function (): void {
    test('offerings cannot be added to an archived term', function (): void {
        $archived = AcademicTerm::factory()->archived()->create();
        $section = CollegeSection::factory()->create(['academic_term_id' => $archived->id]);

        $this->postJson('/api/v1/course-offerings', offeringPayload([
            'academic_term_id' => $archived->id,
            'college_section_id' => $section->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('academic_term_id');
    });

    test('offerings in an archived term are read-only', function (): void {
        $offering = CourseOffering::factory()->create([
            'academic_term_id' => AcademicTerm::factory()->archived(),
        ]);

        $this->patchJson("/api/v1/course-offerings/{$offering->id}", ['course_id' => $this->course->id])
            ->assertForbidden()
            ->assertJsonPath('message', 'This offering belongs to an archived term and is read-only.');
    });
});

describe('listing', function (): void {
    beforeEach(function (): void {
        CourseOffering::factory()->create(offeringPayload());
        CourseOffering::factory()->create(offeringPayload(['college_section_id' => $this->sectionB->id]));
        // Another term must never leak in.
        CourseOffering::factory()->create(['course_id' => $this->course->id]);
    });

    test('listing offerings requires a term', function (): void {
        $this->getJson('/api/v1/course-offerings')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filter.academic_term_id');
    });

    test('filters by year, section and course search', function (): void {
        $this->getJson(offeringsUri())->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(offeringsUri('&filter[college_year]=3'))->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(offeringsUri('&filter[college_year]=1'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(offeringsUri("&filter[college_section_id]={$this->sectionB->id}"))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(offeringsUri('&filter[search]=it 30'))->assertOk()->assertJsonCount(2, 'data');
    });

    test('professor can list offerings but not create them', function (): void {
        $professor = User::factory()->create();
        $professor->assignRole(RoleRecords::ROLES['professor']['name']);
        Sanctum::actingAs($professor);

        $this->getJson(offeringsUri())->assertOk();
        $this->postJson('/api/v1/course-offerings', offeringPayload())->assertForbidden();
    });
});
