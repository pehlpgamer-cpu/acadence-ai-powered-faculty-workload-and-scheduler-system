<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $postgres = DB::connection()->getDriverName() === 'pgsql';

        Schema::table('users', function (Blueprint $table) use ($postgres): void {
            $publicId = $table->uuid('public_id');
            if ($postgres) {
                $publicId->unique()->default(DB::raw('gen_random_uuid()'));
            } else {
                $publicId->nullable();
            }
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

        if (! $postgres) {
            DB::table('users')->whereNull('public_id')->select('id')->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    DB::table('users')->where('id', $user->id)->update(['public_id' => (string) Str::uuid()]);
                }
            });
            Schema::table('users', function (Blueprint $table): void {
                $table->uuid('public_id')->nullable(false)->change();
                $table->unique('public_id');
            });
        }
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
