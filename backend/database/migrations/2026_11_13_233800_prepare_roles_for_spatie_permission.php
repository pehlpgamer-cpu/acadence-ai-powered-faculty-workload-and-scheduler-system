<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('roles', 'role') && ! Schema::hasColumn('roles', 'name')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->renameColumn('role', 'name');
            });
        }

        if (! Schema::hasColumn('roles', 'guard_name')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->string('guard_name', 32)->default('web')->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'guard_name')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropColumn('guard_name');
            });
        }

        if (Schema::hasColumn('roles', 'name') && ! Schema::hasColumn('roles', 'role')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->renameColumn('name', 'role');
            });
        }
    }
};
