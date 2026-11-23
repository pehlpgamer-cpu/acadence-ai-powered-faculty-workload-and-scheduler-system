<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_generation_runs', function (Blueprint $table): void {
            $table->json('activity')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('schedule_generation_runs', function (Blueprint $table): void {
            $table->dropColumn('activity');
        });
    }
};
