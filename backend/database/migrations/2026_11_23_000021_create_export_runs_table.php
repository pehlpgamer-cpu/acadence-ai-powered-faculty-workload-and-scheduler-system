<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('export_runs')) {
            return;
        }

        // Queued workbook builds. Files live on the local disk under exports/ and are pruned daily.
        Schema::create('export_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->foreignId('schedule_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('scope', 20);
            $table->string('status', 12)->index();
            $table->string('file_path')->nullable();
            $table->string('filename')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
            $table->index(['requested_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_runs');
    }
};
