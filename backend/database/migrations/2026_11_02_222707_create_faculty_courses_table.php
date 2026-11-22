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
        Schema::create('faculty_courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('faculty_id'); // FK deferred: column type must match users.id first
            $table->foreignUuid('course_id'); // FK: 2026_11_23_000000_add_deferred_domain_foreign_keys
            $table->unique(['faculty_id', 'course_id']);
            $table->softDeletesDatetime();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faculty_courses');
    }
};
