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

    /**
     * Intentionally irreversible. up() only normalizes legacy tables, and
     * create_roles_table already defines name/guard_name. Reverting here would
     * break the schema create_roles_table expects on fresh installs.
     */
    public function down(): void
    {
        //
    }
};
