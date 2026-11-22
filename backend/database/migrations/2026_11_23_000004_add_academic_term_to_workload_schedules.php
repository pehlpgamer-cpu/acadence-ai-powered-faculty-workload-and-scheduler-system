<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scopes schedule entries to a term. Nullable so rows written before terms
 * existed survive the upgrade; the API requires a term for every new entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->foreignUuid('academic_term_id')
                ->nullable()
                ->after('id')
                ->constrained('academic_terms')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->dropForeign(['academic_term_id']);
            $table->dropColumn('academic_term_id');
        });
    }
};
