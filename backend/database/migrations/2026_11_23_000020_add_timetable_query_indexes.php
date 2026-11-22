<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the hot timetable reads: per-term lists, conflict checks by faculty,
 * room and day, and offering totals. Additive only; skips any that already exist.
 */
return new class extends Migration
{
    private const array INDEXES = [
        'workload_schedules' => [
            'workload_schedules_term_faculty_day_index' => ['academic_term_id', 'faculty_id', 'day'],
            'workload_schedules_term_room_day_index' => ['academic_term_id', 'room_id', 'day'],
            'workload_schedules_course_offering_index' => ['course_offering_id'],
        ],
        'research_activities' => [
            'research_activities_faculty_term_index' => ['faculty_id', 'academic_term_id'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $name => $columns) {
                if (! Schema::hasIndex($table, $name) && ! Schema::hasIndex($table, $columns)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach (array_keys($indexes) as $name) {
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }
    }
};
