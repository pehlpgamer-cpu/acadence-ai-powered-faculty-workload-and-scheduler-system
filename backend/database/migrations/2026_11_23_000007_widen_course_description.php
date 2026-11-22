<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->string('course_description', 255)->change();
        });
    }

    /**
     * Intentionally irreversible: narrowing back to 32 characters would
     * truncate or reject descriptions saved after this migration.
     */
    public function down(): void
    {
        //
    }
};
