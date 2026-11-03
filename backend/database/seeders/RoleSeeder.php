<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            $this->seed('01a19e7a-0800-7c43-8a20-000000000001', 'admin'),
            $this->seed('01a19e7a-0800-7c43-8a20-000000000002', 'professor'),
            $this->seed('01a19e7a-0800-7c43-8a20-000000000003', 'dean'),
            $this->seed('01a19e7a-0800-7c43-8a20-000000000004', 'registrar'),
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