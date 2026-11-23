<?php

declare(strict_types=1);

use App\Const\RoleRecords;
use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\CurriculumVersion;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(RolePermissionSeeder::class);

    $this->term = AcademicTerm::factory()->create();
    $this->bsit = Program::factory()->create(['code' => 'BSIT']);
    $this->curriculum = sectionCurriculum($this->bsit);
});

function actAs(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleRecords::ROLES[$role]['name']);
    Sanctum::actingAs($user);

    return $user;
}

function sectionCurriculum(Program $program): CurriculumVersion
{
    return CurriculumVersion::create(['program_id' => $program->id, 'version' => 1, 'name' => 'Initial', 'status' => 'published']);
}

function sectionPayload(array $overrides = []): array
{
    return [
        'academic_term_id' => test()->term->id,
        'program_id' => test()->bsit->id,
        'curriculum_version_id' => test()->curriculum->id,
        'college_year' => 3,
        'section_number' => 3,
        'section_code' => 'F3',
        'student_quantity' => 40,
        ...$overrides,
    ];
}

function sectionsUri(string $query = ''): string
{
    return '/api/v1/college-sections?filter[academic_term_id]='.test()->term->id.$query;
}

describe('programs', function (): void {
    test('registrar creates a program with an uppercased code', function (): void {
        actAs('registrar');

        $this->postJson('/api/v1/programs', ['code' => ' bscs ', 'name' => 'BS Computer Science'])
            ->assertCreated()
            ->assertJsonPath('data.attributes.code', 'BSCS');
    });

    test('program codes are unique regardless of case', function (): void {
        actAs('registrar');

        $this->postJson('/api/v1/programs', ['code' => 'bsit', 'name' => 'Duplicate'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    });

    test('professor can list programs but not create them', function (): void {
        actAs('professor');

        $this->getJson('/api/v1/programs')->assertOk();
        $this->postJson('/api/v1/programs', ['code' => 'BSIS', 'name' => 'x'])->assertForbidden();
    });
});

describe('section identity', function (): void {
    beforeEach(fn () => actAs('registrar'));

    test('a section gets a display label like BSIT 3-F3', function (): void {
        $this->postJson('/api/v1/college-sections', sectionPayload(['section_code' => 'f3']))
            ->assertCreated()
            ->assertJsonPath('data.attributes.section_code', 'F3')
            ->assertJsonPath('data.attributes.label', 'BSIT 3-F3');
    });

    test('a section needs a program and a term', function (): void {
        $this->postJson('/api/v1/college-sections', sectionPayload(['program_id' => null, 'academic_term_id' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['program_id', 'academic_term_id']);
    });

    test('student count must be a non-negative integer', function (mixed $count): void {
        $this->postJson('/api/v1/college-sections', sectionPayload(['student_quantity' => $count]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('student_quantity');
    })->with([-1, 'forty', 1.5]);

    test('the same section cannot exist twice in one term and program', function (): void {
        CollegeSection::factory()->create(sectionPayload());

        $this->postJson('/api/v1/college-sections', sectionPayload(['section_number' => 9]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('section_code');
    });

    test('the same code is allowed in another term or program', function (): void {
        CollegeSection::factory()->create(sectionPayload());

        $this->postJson('/api/v1/college-sections', sectionPayload([
            'academic_term_id' => AcademicTerm::factory()->create()->id,
        ]))->assertCreated();

        $program = Program::factory()->create();
        $this->postJson('/api/v1/college-sections', sectionPayload([
            'program_id' => $program->id,
            'curriculum_version_id' => sectionCurriculum($program)->id,
        ]))->assertCreated();
    });

    test('PATCH to a code that already exists is rejected', function (): void {
        CollegeSection::factory()->create(sectionPayload());
        $other = CollegeSection::factory()->create(sectionPayload(['section_code' => 'F4', 'section_number' => 4]));

        $this->patchJson("/api/v1/college-sections/{$other->id}", ['section_code' => 'F3'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('section_code');
    });
});

describe('selecting sections', function (): void {
    beforeEach(function (): void {
        actAs('professor');

        $this->third = collect(['F1', 'F2', 'F3'])->map(fn (string $code, int $i) => CollegeSection::factory()->create(
            sectionPayload(['section_code' => $code, 'section_number' => $i + 1]),
        ));
        CollegeSection::factory()->create(sectionPayload(['college_year' => 2, 'section_code' => 'F1']));
        // Same year in another term must not leak in.
        CollegeSection::factory()->create(sectionPayload(['academic_term_id' => AcademicTerm::factory()->create()->id]));
    });

    test('listing sections requires a term', function (): void {
        $this->getJson('/api/v1/college-sections')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filter.academic_term_id');
    });

    test('every section in a selected year', function (): void {
        $this->getJson(sectionsUri('&filter[college_year]=3'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.label', 'BSIT 3-F1');
    });

    test('several selected sections', function (): void {
        $ids = $this->third->take(2)->pluck('id')->implode(',');

        $this->getJson(sectionsUri("&filter[id]={$ids}"))->assertOk()->assertJsonCount(2, 'data');
    });

    test('one section by its full label', function (): void {
        $this->getJson(sectionsUri('&filter[search]=bsit 3-f2'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.section_code', 'F2');
    });

    test('filter by program', function (): void {
        $this->getJson(sectionsUri("&filter[program_id]={$this->bsit->id}"))->assertOk()->assertJsonCount(4, 'data');
        $this->getJson(sectionsUri('&filter[program_id]='.Program::factory()->create()->id))->assertOk()->assertJsonCount(0, 'data');
    });
});

describe('archived terms', function (): void {
    beforeEach(fn () => actAs('registrar'));

    test('sections cannot be added to an archived term', function (): void {
        $archived = AcademicTerm::factory()->archived()->create();

        $this->postJson('/api/v1/college-sections', sectionPayload(['academic_term_id' => $archived->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('academic_term_id');
    });

    test('sections in an archived term are read-only', function (): void {
        $section = CollegeSection::factory()->create(sectionPayload([
            'academic_term_id' => AcademicTerm::factory()->archived()->create()->id,
        ]));

        $this->patchJson("/api/v1/college-sections/{$section->id}", ['student_quantity' => 10])
            ->assertForbidden()
            ->assertJsonPath('message', 'This section belongs to an archived term and is read-only.');
        $this->deleteJson("/api/v1/college-sections/{$section->id}")->assertForbidden();

        $this->assertDatabaseHas('college_sections', ['id' => $section->id, 'student_quantity' => 40]);
    });
});
