<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use App\Const\RoleRecords;
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            $this->seed(
                RoleRecords::ROLES['registrar']['id'], 
                RoleRecords::ROLES['registrar']['role']
            ),
            $this->seed(
                RoleRecords::ROLES['professor']['id'], 
                RoleRecords::ROLES['professor']['role']
            ),
            $this->seed(
                RoleRecords::ROLES['dean']['id'], 
                RoleRecords::ROLES['dean']['role']
            ),
        ];

        foreach ($roles as $role) {
            Role::query()->create([
                'id' => $role['id'],
                'role' => $role['role'],
            ]);
        }
    }

    private function seed(string $id, string $role): array
    {
        return [
            'id' => $id,
            'role' => $role,
        ];
    }
}