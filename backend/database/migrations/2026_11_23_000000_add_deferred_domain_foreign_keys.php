<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds foreign keys whose referenced tables are created after the referencing table.
 * Each key is skipped when it already exists, so databases created before this fix
 * (where the key was added inline) upgrade without changes or data loss.
 */
return new class extends Migration
{
    /**
     * @var list<array{table: string, column: string, references: string, onDelete: string}>
     */
    private array $keys = [
        ['table' => 'rooms', 'column' => 'room_type_id', 'references' => 'room_types', 'onDelete' => 'restrict'],
        ['table' => 'faculty_courses', 'column' => 'course_id', 'references' => 'courses', 'onDelete' => 'cascade'],
        ['table' => 'workload_schedules', 'column' => 'workload_type_id', 'references' => 'workload_types', 'onDelete' => 'restrict'],
        ['table' => 'workload_schedules', 'column' => 'course_id', 'references' => 'courses', 'onDelete' => 'set null'],
        ['table' => 'workload_schedules', 'column' => 'room_id', 'references' => 'rooms', 'onDelete' => 'set null'],
    ];

    public function up(): void
    {
        foreach ($this->keys as $key) {
            if ($this->hasForeignKey($key['table'], $key['column'])) {
                continue;
            }

            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->foreign($key['column'])
                    ->references('id')
                    ->on($key['references'])
                    ->onDelete($key['onDelete']);
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->keys) as $key) {
            if (! $this->hasForeignKey($key['table'], $key['column'])) {
                continue;
            }

            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->dropForeign([$key['column']]);
            });
        }
    }

    private function hasForeignKey(string $table, string $column): bool
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if ($foreignKey['columns'] === [$column]) {
                return true;
            }
        }

        return false;
    }
};
