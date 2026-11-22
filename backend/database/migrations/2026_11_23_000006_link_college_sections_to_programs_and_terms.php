<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sections belong to a program and an academic term and get a display code
 * ("F3" in "BSIT 3-F3"). Columns are nullable so existing rows survive the
 * upgrade; the API requires all three for every new or replaced section.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('college_sections', function (Blueprint $table): void {
            $table->foreignUuid('academic_term_id')->nullable()->after('id')
                ->constrained('academic_terms')->restrictOnDelete();
            $table->foreignUuid('program_id')->nullable()->after('academic_term_id')
                ->constrained('programs')->restrictOnDelete();
            $table->string('section_code', 8)->nullable()->after('section_number');

            $table->index(['academic_term_id', 'program_id', 'college_year']);
        });
    }

    public function down(): void
    {
        Schema::table('college_sections', function (Blueprint $table): void {
            $table->dropIndex(['academic_term_id', 'program_id', 'college_year']);
            $table->dropForeign(['program_id']);
            $table->dropForeign(['academic_term_id']);
            $table->dropColumn(['academic_term_id', 'program_id', 'section_code']);
        });
    }
};
