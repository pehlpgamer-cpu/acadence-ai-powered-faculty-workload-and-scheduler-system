<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_generation_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('schedule_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->uuid('request_key');
            $table->string('status', 12);
            $table->json('settings');
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['requested_by', 'request_key']);
            $table->index(['academic_term_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_generation_runs');
    }
};
