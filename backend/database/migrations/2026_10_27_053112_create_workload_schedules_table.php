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
            $table->foreignUuid('workload_type_id'); // FK: 2026_11_23_000000_add_deferred_domain_foreign_keys
            $table->foreignId('faculty_id'); // users.id is an integer. FK: 2026_11_23_000002_convert_faculty_ids_to_user_keys
            $table->foreignUuid('course_id')->nullable(); // FK: 2026_11_23_000000_add_deferred_domain_foreign_keys
            $table->foreignUuid('room_id')->nullable(); // FK: 2026_11_23_000000_add_deferred_domain_foreign_keys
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
