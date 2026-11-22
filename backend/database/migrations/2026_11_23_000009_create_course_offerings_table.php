<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A course offering is one catalog course taught to one section in one term.
 * The same course offered to several sections gets one row per section, so
 * their schedules and totals never mix. It holds no faculty: who MAY teach is
 * faculty_courses, who DOES teach is the workload schedule entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_offerings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_term_id')->constrained('academic_terms')->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignUuid('college_section_id')->constrained('college_sections')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletesDatetime();

            // Uniqueness of (term, course, section) is validated among non-deleted rows.
            $table->index(['academic_term_id', 'course_id']);
            $table->index('college_section_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_offerings');
    }
};
