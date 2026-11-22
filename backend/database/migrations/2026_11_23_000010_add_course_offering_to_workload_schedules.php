<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teaching entries point at the offering they teach. Nullable: non-teaching
 * entries (consultation, research) and rows older than offerings have none.
 * course_id stays, kept equal to the offering's course by the API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->foreignUuid('course_offering_id')
                ->nullable()
                ->after('course_id')
                ->constrained('course_offerings')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workload_schedules', function (Blueprint $table): void {
            $table->dropForeign(['course_offering_id']);
            $table->dropColumn('course_offering_id');
        });
    }
};
