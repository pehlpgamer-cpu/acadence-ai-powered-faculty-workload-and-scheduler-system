<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_terms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('academic_year', 9); // "2026-2027"
            $table->unsignedTinyInteger('semester'); // 1, 2, or 3 (summer)
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 16)->default('active')->index();
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletesDatetime();

            $table->index(['academic_year', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_terms');
    }
};
