<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workload_policy_revisions', function (Blueprint $table) {
            $table->decimal('teaching_per_scheduled_hour', 10, 4)->nullable();
            $table->decimal('teaching_per_course_unit', 10, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('workload_policy_revisions', function (Blueprint $table) {
            $table->dropColumn(['teaching_per_scheduled_hour', 'teaching_per_course_unit']);
        });
    }
};
