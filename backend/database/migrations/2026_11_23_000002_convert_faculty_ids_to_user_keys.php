<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * faculty_id used to be a UUID column, but users.id is an integer. Fresh installs
 * now create an integer column; older databases are converted here. Every existing
 * value must already be a valid integer user ID, otherwise the migration stops
 * instead of discarding data. Then the users foreign key is added.
 */
return new class extends Migration
{
    /**
     * @var array<string, array{onDelete: string, unique: list<string>|null}>
     */
    private array $tables = [
        'workload_schedules' => ['onDelete' => 'restrict', 'unique' => null],
        'faculty_courses' => ['onDelete' => 'cascade', 'unique' => ['faculty_id', 'course_id']],
    ];

    public function up(): void
    {
        foreach ($this->tables as $table => $options) {
            if (! $this->isIntegerColumn($table)) {
                $this->convertToInteger($table, $options['unique']);
            }

            if (! $this->hasUsersForeignKey($table)) {
                Schema::table($table, function (Blueprint $blueprint) use ($options): void {
                    $blueprint->foreign('faculty_id')
                        ->references('id')
                        ->on('users')
                        ->onDelete($options['onDelete']);
                });
            }
        }
    }

    /**
     * Drops only the foreign keys. The column stays an integer: going back to
     * UUID would make every stored user reference invalid.
     */
    public function down(): void
    {
        foreach (array_keys($this->tables) as $table) {
            if ($this->hasUsersForeignKey($table)) {
                Schema::table($table, function (Blueprint $blueprint): void {
                    $blueprint->dropForeign(['faculty_id']);
                });
            }
        }
    }

    /**
     * @param  list<string>|null  $unique
     */
    private function convertToInteger(string $table, ?array $unique): void
    {
        $invalid = DB::table($table)
            ->pluck('faculty_id')
            ->reject(fn (mixed $value): bool => ctype_digit((string) $value))
            ->count();

        if ($invalid > 0) {
            throw new RuntimeException(
                "{$table}.faculty_id has {$invalid} value(s) that are not integer user IDs. Fix them before migrating."
            );
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $unique): void {
            if ($this->hasUsersForeignKey($table)) {
                $blueprint->dropForeign(['faculty_id']);
            }

            if ($unique !== null) {
                $blueprint->dropUnique($unique);
            }
        });

        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->unsignedBigInteger('faculty_id_int')->nullable();
        });

        $integerType = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true) ? 'UNSIGNED' : 'BIGINT';
        DB::table($table)->update(['faculty_id_int' => DB::raw("CAST(faculty_id AS {$integerType})")]);

        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->dropColumn('faculty_id');
        });

        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->renameColumn('faculty_id_int', 'faculty_id');
        });

        Schema::table($table, function (Blueprint $blueprint) use ($unique): void {
            $blueprint->unsignedBigInteger('faculty_id')->nullable(false)->change();

            if ($unique !== null) {
                $blueprint->unique($unique);
            }
        });
    }

    private function isIntegerColumn(string $table): bool
    {
        $type = strtolower(Schema::getColumnType($table, 'faculty_id'));

        return in_array($type, ['integer', 'int', 'int4', 'int8', 'bigint'], true);
    }

    private function hasUsersForeignKey(string $table): bool
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if ($foreignKey['columns'] === ['faculty_id']) {
                return true;
            }
        }

        return false;
    }
};
