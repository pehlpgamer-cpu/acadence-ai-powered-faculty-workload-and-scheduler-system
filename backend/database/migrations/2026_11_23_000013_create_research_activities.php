<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('faculty_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->decimal('credited_workload', 10, 2);
            $table->timestamps();
            $table->index(['academic_term_id', 'faculty_id']);
        });

        Schema::create('research_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_activity_id')->constrained()->cascadeOnDelete();
            $table->string('day', 3);
            $table->time('time_start');
            $table->time('time_end');
            $table->unique(['research_activity_id', 'day', 'time_start', 'time_end'], 'research_block_identity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_blocks');
        Schema::dropIfExists('research_activities');
    }
};
