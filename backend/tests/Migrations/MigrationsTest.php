<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Runs the real migration set against the configured test connection.
 * Both PHPUnit configurations use the dedicated PostgreSQL test database.
 */
function foreignKeyColumns(string $table): array
{
    return collect(Schema::getForeignKeys($table))
        ->map(fn (array $key): string => implode(',', $key['columns']).'->'.$key['foreign_table'])
        ->all();
}

/**
 * Rollback steps needed to undo $migration and everything after it,
 * so these tests keep working when new migrations are added.
 */
function stepsSince(string $migration): int
{
    return collect(glob(database_path('migrations/*.php')))
        ->map(fn (string $path): string => basename($path, '.php'))
        ->filter(fn (string $name): bool => strcmp($name, $migration) >= 0)
        ->count();
}

beforeEach(function (): void {
    $this->artisan('migrate:fresh')->assertSuccessful();
});

test('a fresh install creates every deferred foreign key', function (): void {
    expect(foreignKeyColumns('rooms'))->toContain('room_type_id->room_types', 'building_id->buildings')
        ->and(foreignKeyColumns('faculty_courses'))->toContain('course_id->courses', 'faculty_id->users')
        ->and(foreignKeyColumns('workload_schedules'))->toContain(
            'workload_type_id->workload_types',
            'faculty_id->users',
            'course_id->courses',
            'room_id->rooms',
        );
});

test('faculty ids are integer columns matching users.id', function (): void {
    foreach (['workload_schedules', 'faculty_courses'] as $table) {
        expect(strtolower(Schema::getColumnType($table, 'faculty_id')))
            ->toBeIn(['integer', 'int', 'int4', 'int8', 'bigint']);
    }
});

test('a fresh install creates the telescope tables', function (): void {
    expect(Schema::hasTable('telescope_entries'))->toBeTrue()
        ->and(Schema::hasTable('telescope_entries_tags'))->toBeTrue()
        ->and(Schema::hasTable('telescope_monitoring'))->toBeTrue();
});

test('every migration rolls back and re-runs cleanly', function (): void {
    $this->artisan('migrate:reset')->assertSuccessful();

    expect(Schema::hasTable('rooms'))->toBeFalse()
        ->and(Schema::hasTable('workload_schedules'))->toBeFalse()
        ->and(Schema::hasTable('roles'))->toBeFalse();

    $this->artisan('migrate')->assertSuccessful();

    expect(foreignKeyColumns('rooms'))->toContain('room_type_id->room_types');
});

test('re-applying the deferred keys keeps existing data', function (): void {
    $buildingId = (string) Str::uuid();
    $roomTypeId = (string) Str::uuid();
    $roomId = (string) Str::uuid();

    DB::table('buildings')->insert(['id' => $buildingId, 'name' => 'CAS', 'floors' => 2, 'rooms' => 10]);
    DB::table('room_types')->insert(['id' => $roomTypeId, 'type' => 'Lecture']);
    DB::table('rooms')->insert(['id' => $roomId, 'name' => '101', 'room_type_id' => $roomTypeId, 'building_id' => $buildingId]);

    // Roll back from the deferred-key migration onward, then apply again.
    $this->artisan('migrate:rollback', ['--step' => stepsSince('2026_11_23_000000_add_deferred_domain_foreign_keys')])->assertSuccessful();
    expect(foreignKeyColumns('rooms'))->not->toContain('room_type_id->room_types');

    $this->artisan('migrate')->assertSuccessful();

    expect(foreignKeyColumns('rooms'))->toContain('room_type_id->room_types');
    $this->assertDatabaseHas('rooms', ['id' => $roomId, 'room_type_id' => $roomTypeId]);
});

test('the deferred key migration skips keys that already exist', function (): void {
    $migration = require database_path('migrations/2026_11_23_000000_add_deferred_domain_foreign_keys.php');

    $migration->up();

    expect(collect(foreignKeyColumns('rooms'))->filter(fn (string $key): bool => $key === 'room_type_id->room_types'))
        ->toHaveCount(1);
});

test('the faculty key migration re-runs without changing existing data', function (): void {
    $userId = DB::table('users')->insertGetId([
        'name' => 'Faculty', 'email' => 'faculty@example.com', 'password' => 'x',
    ]);
    $typeId = (string) Str::uuid();
    DB::table('workload_types')->insert(['id' => $typeId, 'type' => 'lecture']);
    $scheduleId = (string) Str::uuid();
    DB::table('workload_schedules')->insert([
        'id' => $scheduleId, 'time_start' => '08:00:00', 'time_end' => '09:30:00', 'day' => 'mon',
        'workload_type_id' => $typeId, 'faculty_id' => $userId,
    ]);

    $this->artisan('migrate:rollback', ['--step' => stepsSince('2026_11_23_000002_convert_faculty_ids_to_user_keys')])->assertSuccessful();
    expect(foreignKeyColumns('workload_schedules'))->not->toContain('faculty_id->users');

    $this->artisan('migrate')->assertSuccessful();

    expect(foreignKeyColumns('workload_schedules'))->toContain('faculty_id->users');
    $this->assertDatabaseHas('workload_schedules', ['id' => $scheduleId, 'faculty_id' => $userId]);
});

test('schedules reference academic terms', function (): void {
    expect(Schema::hasTable('academic_terms'))->toBeTrue()
        ->and(foreignKeyColumns('workload_schedules'))->toContain('academic_term_id->academic_terms')
        ->and(foreignKeyColumns('college_sections'))->toContain('academic_term_id->academic_terms', 'program_id->programs');
});

test('courses keep contact time in minutes and offerings link term, course and section', function (): void {
    expect(Schema::hasColumns('courses', ['lecture_minutes', 'laboratory_minutes', 'total_minutes']))->toBeTrue()
        ->and(Schema::hasColumn('courses', 'weekly_hours'))->toBeFalse()
        ->and(foreignKeyColumns('course_offerings'))->toContain(
            'academic_term_id->academic_terms',
            'course_id->courses',
            'college_section_id->college_sections',
        )
        ->and(foreignKeyColumns('workload_schedules'))->toContain('course_offering_id->course_offerings');
});

test('hour-based course data converts to minutes and back', function (): void {
    $this->artisan('migrate:rollback', ['--step' => stepsSince('2026_11_23_000008_store_course_contact_time_in_minutes')])->assertSuccessful();

    $id = (string) Str::uuid();
    DB::table('courses')->insert([
        'id' => $id, 'course_code' => 'IT 101', 'course_description' => 'Intro',
        'total_hours' => 54, 'weekly_hours' => 3.5, 'units' => 3, 'semester' => 1, 'college_year' => 1,
    ]);

    $this->artisan('migrate')->assertSuccessful();

    $this->assertDatabaseHas('courses', ['id' => $id, 'lecture_minutes' => 210, 'laboratory_minutes' => 0, 'total_minutes' => 3240]);
});
