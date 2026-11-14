<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Const\RoleRecords;
use App\Enums\Permission as PermissionName;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findByName(RoleRecords::ROLES['registrar']['name'])
            ->syncPermissions(PermissionName::cases());

        $readPermissions = [
            PermissionName::ViewAnyUser,
            PermissionName::ViewUser,
            PermissionName::ViewAnyBuilding,
            PermissionName::ViewBuilding,
        ];

        Role::findByName(RoleRecords::ROLES['dean']['name'])
            ->syncPermissions($readPermissions);

        Role::findByName(RoleRecords::ROLES['professor']['name'])
            ->syncPermissions($readPermissions);
    }
}
