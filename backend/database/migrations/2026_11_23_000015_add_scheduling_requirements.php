<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable();
        });

        Schema::table('course_offerings', function (Blueprint $table) {
            $table->foreignUuid('required_room_type_id')->nullable()->constrained('room_types')->restrictOnDelete();
        });

        Schema::create('scheduling_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('faculty_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('room_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('day', 3);
            $table->time('time_start');
            $table->time('time_end');
            $table->index(['academic_term_id', 'faculty_id', 'day']);
            $table->index(['academic_term_id', 'room_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduling_windows');
        Schema::table('course_offerings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('required_room_type_id');
        });
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }
};
