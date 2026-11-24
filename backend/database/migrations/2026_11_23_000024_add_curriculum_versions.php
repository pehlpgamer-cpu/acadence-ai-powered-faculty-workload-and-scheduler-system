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
        Schema::table('courses', function (Blueprint $table): void {
            $table->integer('college_year')->nullable()->change();
            $table->integer('semester')->nullable()->change();
        });

        Schema::create('curriculum_versions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('name', 100);
            $table->string('status', 12)->default('draft');
            $table->timestamps();
            $table->unique(['program_id', 'version']);
            $table->unique(['id', 'program_id']);
        });

        Schema::create('curriculum_placements', function (Blueprint $table): void {
            $table->foreignUuid('curriculum_version_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('college_year');
            $table->unsignedSmallInteger('semester');
            $table->primary(['curriculum_version_id', 'course_id']);
        });

        DB::statement("ALTER TABLE curriculum_versions ADD CONSTRAINT curriculum_version_status_check CHECK (status IN ('draft', 'published', 'retired'))");
        DB::statement('ALTER TABLE curriculum_placements ADD CONSTRAINT curriculum_version_placement_check CHECK (college_year BETWEEN 1 AND 4 AND semester BETWEEN 1 AND 3)');

        Schema::table('college_sections', function (Blueprint $table): void {
            $table->uuid('curriculum_version_id')->nullable()->index();
            $table->foreign(['curriculum_version_id', 'program_id'], 'sections_curriculum_program_fk')
                ->references(['id', 'program_id'])->on('curriculum_versions')->restrictOnDelete();
        });
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE college_sections ADD CONSTRAINT sections_curriculum_program_check
                CHECK (curriculum_version_id IS NULL OR program_id IS NOT NULL)');
        }

        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->string('exception_reason', 500)->nullable();
        });
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->foreignUuid('standalone_term_id')->nullable()->constrained('academic_terms')->restrictOnDelete();
            $table->foreignUuid('legacy_course_id')->nullable()->constrained('courses')->restrictOnDelete();
            $table->index('standalone_term_id');
        });

        DB::statement('UPDATE workload_schedules SET standalone_term_id = academic_term_id, legacy_course_id = course_id WHERE course_offering_id IS NULL');
        DB::statement('ALTER TABLE workload_schedules ADD CONSTRAINT workload_standalone_context_check
            CHECK (course_offering_id IS NULL OR (standalone_term_id IS NULL AND legacy_course_id IS NULL))');

        if (DB::connection()->getDriverName() !== 'pgsql') {
            Schema::table('course_offerings', function (Blueprint $table): void {
                $table->unique(['college_section_id', 'course_id', 'active_offering'], 'offerings_active_section_course_v2_unique');
                $table->dropUnique('offerings_active_section_course_unique');
            });

            return;
        }

        DB::statement('CREATE UNIQUE INDEX offerings_active_section_course_v2_unique
            ON course_offerings (college_section_id, course_id) WHERE deleted_at IS NULL');
        DB::statement('DROP INDEX offerings_active_section_course_unique');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION keep_offering_mirror() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.academic_term_id IS NULL THEN
                    SELECT academic_term_id INTO NEW.academic_term_id FROM college_sections WHERE id = NEW.college_section_id;
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER course_offering_mirror BEFORE INSERT ON course_offerings
                FOR EACH ROW EXECUTE FUNCTION keep_offering_mirror();

            CREATE OR REPLACE FUNCTION keep_workload_mirrors() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                resolved_term uuid;
                resolved_course uuid;
            BEGIN
                IF NEW.course_offering_id IS NOT NULL THEN
                    SELECT academic_term_id, course_id INTO resolved_term, resolved_course
                    FROM course_offerings WHERE id = NEW.course_offering_id;
                    IF NEW.academic_term_id IS NULL OR (TG_OP = 'UPDATE' AND NEW.academic_term_id IS NOT DISTINCT FROM OLD.academic_term_id) THEN
                        NEW.academic_term_id := resolved_term;
                    END IF;
                    IF NEW.course_id IS NULL OR (TG_OP = 'UPDATE' AND NEW.course_id IS NOT DISTINCT FROM OLD.course_id) THEN
                        NEW.course_id := resolved_course;
                    END IF;
                    NEW.standalone_term_id := NULL;
                    NEW.legacy_course_id := NULL;
                ELSIF TG_OP = 'INSERT' THEN
                    NEW.standalone_term_id := coalesce(NEW.standalone_term_id, NEW.academic_term_id);
                    NEW.legacy_course_id := coalesce(NEW.legacy_course_id, NEW.course_id);
                    NEW.academic_term_id := NEW.standalone_term_id;
                    NEW.course_id := NEW.legacy_course_id;
                ELSE
                    IF OLD.course_offering_id IS NOT NULL THEN
                        NEW.standalone_term_id := coalesce(NEW.standalone_term_id, NEW.academic_term_id);
                        IF NEW.course_id IS DISTINCT FROM OLD.course_id THEN
                            NEW.legacy_course_id := coalesce(NEW.legacy_course_id, NEW.course_id);
                        END IF;
                    END IF;
                    IF OLD.course_offering_id IS NULL AND NEW.standalone_term_id IS NOT DISTINCT FROM OLD.standalone_term_id
                        AND NEW.academic_term_id IS DISTINCT FROM OLD.academic_term_id THEN
                        NEW.standalone_term_id := NEW.academic_term_id;
                    END IF;
                    IF OLD.course_offering_id IS NULL AND NEW.legacy_course_id IS NOT DISTINCT FROM OLD.legacy_course_id
                        AND NEW.course_id IS DISTINCT FROM OLD.course_id THEN
                        NEW.legacy_course_id := NEW.course_id;
                    END IF;
                    NEW.academic_term_id := NEW.standalone_term_id;
                    NEW.course_id := NEW.legacy_course_id;
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER workload_context_mirrors BEFORE INSERT OR UPDATE ON workload_schedules
                FOR EACH ROW EXECUTE FUNCTION keep_workload_mirrors();

            CREATE OR REPLACE FUNCTION protect_offered_section() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF (OLD.academic_term_id, OLD.program_id, OLD.college_year)
                    IS DISTINCT FROM (NEW.academic_term_id, NEW.program_id, NEW.college_year)
                    OR (OLD.curriculum_version_id IS NOT NULL
                        AND OLD.curriculum_version_id IS DISTINCT FROM NEW.curriculum_version_id) THEN
                    IF EXISTS (SELECT 1 FROM course_offerings WHERE college_section_id = OLD.id) THEN
                        RAISE EXCEPTION 'The term, program, year, and curriculum are fixed once the section has offerings.'
                            USING ERRCODE = '23514', CONSTRAINT = 'offered_section_identity_check';
                    END IF;
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER offered_section_identity BEFORE UPDATE ON college_sections
                FOR EACH ROW EXECUTE FUNCTION protect_offered_section();
            SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $this->dropPostgresTriggers();
            DB::statement('CREATE UNIQUE INDEX offerings_active_section_course_unique
                ON course_offerings (academic_term_id, college_section_id, course_id) WHERE deleted_at IS NULL');
            DB::statement('DROP INDEX offerings_active_section_course_v2_unique');
        } else {
            Schema::table('course_offerings', function (Blueprint $table): void {
                $table->unique(['academic_term_id', 'college_section_id', 'course_id', 'active_offering'],
                    'offerings_active_section_course_unique');
                $table->dropUnique('offerings_active_section_course_v2_unique');
            });
        }

        $dropCheck = DB::connection()->getDriverName() === 'mysql' ? 'DROP CHECK' : 'DROP CONSTRAINT';
        DB::statement("ALTER TABLE workload_schedules {$dropCheck} workload_standalone_context_check");
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->dropForeign(['standalone_term_id']);
            $table->dropForeign(['legacy_course_id']);
            $table->dropIndex(['standalone_term_id']);
            $table->dropColumn(['standalone_term_id', 'legacy_course_id']);
        });
        Schema::table('course_offerings', fn (Blueprint $table) => $table->dropColumn('exception_reason'));
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE college_sections DROP CONSTRAINT sections_curriculum_program_check');
        }
        Schema::table('college_sections', function (Blueprint $table): void {
            $table->dropForeign('sections_curriculum_program_fk');
        });
        Schema::table('college_sections', function (Blueprint $table): void {
            // InnoDB may keep its implicit FK index after the constraint is dropped.
            if (Schema::hasIndex('college_sections', 'sections_curriculum_program_fk')) {
                $table->dropIndex('sections_curriculum_program_fk');
            }
            $table->dropColumn('curriculum_version_id');
        });
        Schema::dropIfExists('curriculum_placements');
        Schema::dropIfExists('curriculum_versions');
    }

    private function dropPostgresTriggers(): void
    {
        DB::statement('DROP TRIGGER offered_section_identity ON college_sections');
        DB::statement('DROP FUNCTION protect_offered_section()');
        DB::statement('DROP TRIGGER workload_context_mirrors ON workload_schedules');
        DB::statement('DROP FUNCTION keep_workload_mirrors()');
        DB::statement('DROP TRIGGER course_offering_mirror ON course_offerings');
        DB::statement('DROP FUNCTION keep_offering_mirror()');
    }
};
