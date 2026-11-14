<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role_id')) {
            return;
        }

        DB::table('users')
            ->whereNotNull('role_id')
            ->orderBy('id')
            ->each(function (object $user): void {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $user->role_id,
                    'model_type' => User::class,
                    'model_id' => $user->id,
                ]);
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('role_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('role_id')->nullable();
        });

        DB::table('model_has_roles')
            ->where('model_type', User::class)
            ->orderBy('model_id')
            ->each(function (object $assignment): void {
                DB::table('users')
                    ->where('id', $assignment->model_id)
                    ->update(['role_id' => $assignment->role_id]);
            });
    }
};
