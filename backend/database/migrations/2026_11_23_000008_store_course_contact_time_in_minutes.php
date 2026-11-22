<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Floating-point hours become integer minutes, and weekly contact time is split
 * into lecture and laboratory. Existing weekly hours are kept as lecture time
 * (the split was never recorded); total hours become total minutes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->unsignedInteger('lecture_minutes')->default(0)->after('course_description');
            $table->unsignedInteger('laboratory_minutes')->default(0)->after('lecture_minutes');
            $table->unsignedInteger('total_minutes')->default(0)->after('laboratory_minutes');
        });

        DB::table('courses')->update([
            'lecture_minutes' => DB::raw('CAST(ROUND(weekly_hours * 60) AS INTEGER)'),
            'total_minutes' => DB::raw('CAST(ROUND(total_hours * 60) AS INTEGER)'),
        ]);

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn(['weekly_hours', 'total_hours']);
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->float('total_hours')->default(0);
            $table->float('weekly_hours')->default(0);
        });

        DB::table('courses')->update([
            'weekly_hours' => DB::raw('(lecture_minutes + laboratory_minutes) / 60.0'),
            'total_hours' => DB::raw('total_minutes / 60.0'),
        ]);

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn(['lecture_minutes', 'laboratory_minutes', 'total_minutes']);
        });
    }
};
