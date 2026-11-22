<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Const\RoleRecords;
use App\Models\Role;
use App\Permissions\V1\Abilities;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent source of truth for roles and their permissions.
 * syncPermissions() overwrites each role's grants on every run.
 */
class RolePermissionSeeder extends Seeder
{
    private const GUARD = 'web';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Abilities::all() as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        // DatabaseSeeder runs WithoutModelEvents, so Spatie's event-based cache
        // refresh never fires. Reset now or syncPermissions() reads a stale cache.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->rolePermissions() as $roleName => $permissions) {
            Role::findOrCreate($roleName, self::GUARD)->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array<string, list<string>>
     */
    private function rolePermissions(): array
    {
        $ownAccount = [
            Abilities::USERS_OWNER_SHOW,
            Abilities::USERS_OWNER_UPDATE,
            Abilities::USERS_OWNER_REPLACE,
        ];

        return [
            RoleRecords::ROLES['registrar']['name'] => Abilities::all(),

            // Read everything, change nothing but their own account.
            RoleRecords::ROLES['dean']['name'] => [
                ...$this->globalReads(),
                Abilities::SCHEDULE_EXPORTS_FACULTY,
                Abilities::SCHEDULE_EXPORTS_SECTIONS,
                Abilities::SCHEDULE_EXPORTS_COMPLETE,
                ...$ownAccount,
            ],

            // Read shared catalog data, their own account and their own schedule.
            RoleRecords::ROLES['professor']['name'] => [
                Abilities::ACADEMIC_TERMS_INDEX, Abilities::ACADEMIC_TERMS_SHOW,
                Abilities::BUILDINGS_INDEX, Abilities::BUILDINGS_SHOW,
                Abilities::ROOMS_INDEX, Abilities::ROOMS_SHOW,
                Abilities::ROOM_TYPES_INDEX, Abilities::ROOM_TYPES_SHOW,
                Abilities::GENDERS_INDEX, Abilities::GENDERS_SHOW,
                Abilities::COURSES_INDEX, Abilities::COURSES_SHOW,
                Abilities::COURSE_OFFERINGS_INDEX, Abilities::COURSE_OFFERINGS_SHOW,
                Abilities::COLLEGE_SECTIONS_INDEX, Abilities::COLLEGE_SECTIONS_SHOW,
                Abilities::PROGRAMS_INDEX, Abilities::PROGRAMS_SHOW,
                Abilities::WORKLOAD_TYPES_INDEX, Abilities::WORKLOAD_TYPES_SHOW,
                Abilities::WORKLOAD_SCHEDULES_OWNER_INDEX,
                Abilities::WORKLOAD_SCHEDULES_OWNER_SHOW,
                Abilities::SCHEDULE_EXPORTS_OWNER_FACULTY,
                ...$ownAccount,
            ],
        ];
    }

    /**
     * Every global (non-owner) index and show permission.
     *
     * @return list<string>
     */
    private function globalReads(): array
    {
        return array_values(array_filter(
            Abilities::all(),
            static fn (string $name): bool => ! str_contains($name, '.owner.')
                && (str_ends_with($name, '.index') || str_ends_with($name, '.show')),
        ));
    }
}
