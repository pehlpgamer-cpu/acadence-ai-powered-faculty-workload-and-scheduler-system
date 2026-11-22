<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculty_designations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('faculty_designation_assignments', function (Blueprint $table) {
            $table->foreignId('faculty_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('faculty_designation_id')->constrained()->restrictOnDelete();
            $table->string('designation_name', 120);
            $table->primary(['faculty_id', 'academic_term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_designation_assignments');
        Schema::dropIfExists('faculty_designations');
    }
};
