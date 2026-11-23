<?php

declare(strict_types=1);

use App\Services\CurriculumBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('LOCK TABLE courses, college_sections, course_offerings, workload_schedules IN ACCESS EXCLUSIVE MODE');
        $issues = array_filter(app(CurriculumBackfill::class)->audit());
        if ($issues !== []) {
            throw new RuntimeException('Curriculum reconciliation is incomplete. Run curriculum:reconcile for record IDs.');
        }

        $mismatch = DB::selectOne(<<<'SQL'
            SELECT
                EXISTS (SELECT 1 FROM course_offerings o JOIN college_sections s ON s.id = o.college_section_id
                    WHERE o.academic_term_id IS DISTINCT FROM s.academic_term_id)
                OR EXISTS (SELECT 1 FROM workload_schedules w LEFT JOIN course_offerings o ON o.id = w.course_offering_id
                    LEFT JOIN college_sections s ON s.id = o.college_section_id
                    WHERE w.academic_term_id IS DISTINCT FROM coalesce(s.academic_term_id, w.standalone_term_id)
                    OR w.course_id IS DISTINCT FROM coalesce(o.course_id, w.legacy_course_id)) AS differs
            SQL)->differs;
        if ($mismatch) {
            throw new RuntimeException('The derived context does not match the legacy course or term. Reconcile differences before cleanup.');
        }

        Schema::create('legacy_catalog_placements', function (Blueprint $table): void {
            $table->foreignUuid('course_id')->primary()->constrained()->restrictOnDelete();
            $table->integer('college_year')->nullable();
            $table->integer('semester')->nullable();
        });
        DB::statement('INSERT INTO legacy_catalog_placements (course_id, college_year, semester)
            SELECT id, college_year, semester FROM courses WHERE college_year IS NOT NULL OR semester IS NOT NULL');

        DB::statement('DROP TRIGGER workload_context_mirrors ON workload_schedules');
        DB::statement('DROP FUNCTION keep_workload_mirrors()');
        DB::statement('DROP TRIGGER course_offering_mirror ON course_offerings');
        DB::statement('DROP FUNCTION keep_offering_mirror()');
        DB::statement('ALTER TABLE workload_schedules DROP CONSTRAINT workload_offering_fields_check');

        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->dropForeign('workload_offering_term_course_fk');
            $table->dropConstrainedForeignId('academic_term_id');
            $table->dropConstrainedForeignId('course_id');
        });
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropForeign('offerings_section_term_fk');
            $table->dropUnique('offerings_id_term_course_unique');
            $table->dropConstrainedForeignId('academic_term_id');
        });
        Schema::table('college_sections', function (Blueprint $table): void {
            $table->dropUnique('sections_id_term_unique');
        });
        DB::statement('ALTER TABLE college_sections ALTER COLUMN curriculum_version_id SET NOT NULL,
            ALTER COLUMN academic_term_id SET NOT NULL, ALTER COLUMN program_id SET NOT NULL');

        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['college_year', 'semester']));
        Schema::rename('program_curriculum_courses', 'legacy_program_curriculum_courses');
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-cleanup PostgreSQL backup to reverse this deployment.');
    }
};
