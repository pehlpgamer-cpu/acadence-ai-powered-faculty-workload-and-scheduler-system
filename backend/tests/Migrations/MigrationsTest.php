<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Runs the real migration set against the configured test connection.
 * phpunit.xml uses SQLite; phpunit.pgsql.xml proves PostgreSQL ordering.
 */
function foreignKeyColumns(string $table): array
{
    return collect(Schema::getForeignKeys($table))
        ->map(fn (array $key): string => implode(',', $key['columns']).'->'.$key['foreign_table'])
        ->all();
}

beforeEach(function (): void {
    $this->artisan('migrate:fresh')->assertSuccessful();
});

test('a fresh install creates every deferred foreign key', function (): void {
    expect(foreignKeyColumns('rooms'))->toContain('room_type_id->room_types', 'building_id->buildings')
        ->and(foreignKeyColumns('faculty_courses'))->toContain('course_id->courses')
        ->and(foreignKeyColumns('workload_schedules'))->toContain(
            'workload_type_id->workload_types',
            'course_id->courses',
            'room_id->rooms',
        );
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

    // Roll back only the telescope + deferred-key migrations, then apply them again.
    $this->artisan('migrate:rollback', ['--step' => 2])->assertSuccessful();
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
