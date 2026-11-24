<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('public_id')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('first_name', 32)->nullable();
            $table->string('middle_name', 32)->nullable();
            $table->string('last_name', 32)->nullable();
            $table->string('major')->nullable();
            $table->date('birth_date')->nullable();
            $table->integer('workload_hours')->default(0);
            $table->integer('overload_priority')->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->foreignUuid('gender_id')->nullable()->constrained('genders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('gender_id');
            $table->dropColumn([
                'public_id', 'first_name', 'middle_name', 'last_name', 'major',
                'birth_date', 'workload_hours', 'overload_priority', 'approved_at',
            ]);
        });
    }
};
