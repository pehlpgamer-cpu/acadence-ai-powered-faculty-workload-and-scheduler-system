<?php

namespace Database\Seeders;

use App\Const\RoleRecords;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleRecords::ROLES as $role) {
            Role::findOrCreate($role['name'], 'web');
        }
    }
}
