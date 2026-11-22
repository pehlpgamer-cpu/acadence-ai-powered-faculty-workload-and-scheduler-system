<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('academic_term_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 12);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->unique(['academic_term_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_versions');
    }
};
