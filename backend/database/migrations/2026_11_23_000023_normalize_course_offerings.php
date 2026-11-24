<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_curriculum_courses', function (Blueprint $table): void {
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('college_year');
            $table->unsignedTinyInteger('semester');
            $table->primary(['program_id', 'course_id']);
        });
        DB::statement('ALTER TABLE program_curriculum_courses ADD CONSTRAINT curriculum_placement_check
            CHECK (college_year > 0 AND semester BETWEEN 1 AND 3)');

        Schema::table('college_sections', function (Blueprint $table): void {
            $table->unique(['id', 'academic_term_id'], 'sections_id_term_unique');
        });
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->foreign(['college_section_id', 'academic_term_id'], 'offerings_section_term_fk')
                ->references(['id', 'academic_term_id'])->on('college_sections')->restrictOnDelete();
            $table->unique(['id', 'academic_term_id', 'course_id'], 'offerings_id_term_course_unique');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX offerings_active_section_course_unique
                ON course_offerings (academic_term_id, college_section_id, course_id) WHERE deleted_at IS NULL');
        } else {
            Schema::table('course_offerings', function (Blueprint $table): void {
                $table->unsignedTinyInteger('active_offering')->nullable()
                    ->storedAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');
                $table->unique(['academic_term_id', 'college_section_id', 'course_id', 'active_offering'],
                    'offerings_active_section_course_unique');
            });
        }

        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->foreign(['course_offering_id', 'academic_term_id', 'course_id'], 'workload_offering_term_course_fk')
                ->references(['id', 'academic_term_id', 'course_id'])->on('course_offerings')->restrictOnDelete();
        });
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE workload_schedules ADD CONSTRAINT workload_offering_fields_check
                CHECK (course_offering_id IS NULL OR (academic_term_id IS NOT NULL AND course_id IS NOT NULL))');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE workload_schedules DROP CONSTRAINT workload_offering_fields_check');
        }
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->dropForeign('workload_offering_term_course_fk');
        });
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropUnique('offerings_active_section_course_unique');
            if (DB::connection()->getDriverName() !== 'pgsql') {
                $table->dropColumn('active_offering');
            }
            $table->dropForeign('offerings_section_term_fk');
            $table->dropUnique('offerings_id_term_course_unique');
        });
        Schema::table('college_sections', function (Blueprint $table): void {
            $table->dropUnique('sections_id_term_unique');
        });
        Schema::dropIfExists('program_curriculum_courses');
    }
};
