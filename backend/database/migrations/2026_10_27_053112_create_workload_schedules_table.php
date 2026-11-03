<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workload_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('is_on_site')->default(true);
            $table->time('time_start');
            $table->time('time_end');
            $table->string('day', 24);
            $table->foreignUuid('workload_type_id')->constrained('workload_types')->restrictOnDelete();
            $table->foreignUuid('faculty_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignUuid('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->softDeletesDatetime();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workload_schedules');
    }
};
