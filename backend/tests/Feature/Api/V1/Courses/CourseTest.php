<?php

declare(strict_types=1);

use App\Const\RoleRecords;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(RolePermissionSeeder::class);

    $registrar = User::factory()->create();
    $registrar->assignRole(RoleRecords::ROLES['registrar']['name']);
    Sanctum::actingAs($registrar);
});

function coursePayload(array $overrides = []): array
{
    return [
        'course_code' => 'IT 301',
        'course_description' => 'Systems Integration and Architecture with Laboratory',
        'units' => 3,
        'lecture_minutes' => 120,
        'laboratory_minutes' => 180,
        'total_minutes' => 5400,
        'semester' => 1,
        'college_year' => 3,
        ...$overrides,
    ];
}

test('lecture and laboratory contact time are stored separately in minutes', function (): void {
    $this->postJson('/api/v1/courses', coursePayload())
        ->assertCreated()
        ->assertJsonPath('data.attributes.lecture_minutes', 120)
        ->assertJsonPath('data.attributes.laboratory_minutes', 180)
        ->assertJsonPath('data.attributes.weekly_minutes', 300)
        ->assertJsonPath('data.attributes.total_minutes', 5400);
});

test('descriptions may be longer than 32 characters, up to 255', function (): void {
    $this->postJson('/api/v1/courses', coursePayload(['course_description' => str_repeat('a', 255)]))
        ->assertCreated();

    $this->postJson('/api/v1/courses', coursePayload([
        'course_code' => 'IT 302',
        'course_description' => str_repeat('a', 256),
    ]))->assertUnprocessable()->assertJsonValidationErrors('course_description');
});

test('contact time must be whole, non-negative minutes', function (string $field, mixed $value): void {
    $this->postJson('/api/v1/courses', coursePayload([$field => $value]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'negative lecture' => ['lecture_minutes', -1],
    'fractional lecture' => ['lecture_minutes', 1.5],
    'text laboratory' => ['laboratory_minutes', 'two hours'],
    'negative total' => ['total_minutes', -30],
]);

test('course codes are uppercased and unique', function (): void {
    $this->postJson('/api/v1/courses', coursePayload(['course_code' => ' it 301 ']))
        ->assertCreated()
        ->assertJsonPath('data.attributes.course_code', 'IT 301');

    $this->postJson('/api/v1/courses', coursePayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course_code');
});

test('summer courses use semester 3', function (): void {
    $this->postJson('/api/v1/courses', coursePayload(['semester' => 3]))->assertCreated();
    $this->postJson('/api/v1/courses', coursePayload(['course_code' => 'IT 399', 'semester' => 4]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('semester');
});

test('PATCH changes only the minutes that are sent', function (): void {
    $course = Course::factory()->create(['lecture_minutes' => 180, 'laboratory_minutes' => 0]);

    $this->patchJson("/api/v1/courses/{$course->id}", ['laboratory_minutes' => 90])
        ->assertOk()
        ->assertJsonPath('data.attributes.lecture_minutes', 180)
        ->assertJsonPath('data.attributes.weekly_minutes', 270);
});

test('search matches the code or description, ignoring case', function (): void {
    Course::factory()->create(['course_code' => 'IT 301', 'course_description' => 'Networking 1']);
    Course::factory()->create(['course_code' => 'CS 101', 'course_description' => 'Algorithms']);

    $this->getJson('/api/v1/courses?filter[search]=network')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/courses?filter[search]=cs 1')->assertOk()->assertJsonCount(1, 'data');
});

test('per_page is capped at 100', function (): void {
    $this->getJson('/api/v1/courses?per_page=500')->assertOk()->assertJsonPath('per_page', 100);
});

test('a course with term offerings cannot be deleted', function (): void {
    $offering = CourseOffering::factory()->create();

    $this->deleteJson("/api/v1/courses/{$offering->course_id}")
        ->assertForbidden()
        ->assertJsonPath('message', 'This course has term offerings. Remove them first.');

    $this->assertNotSoftDeleted('courses', ['id' => $offering->course_id]);
});
