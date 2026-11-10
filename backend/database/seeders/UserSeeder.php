<?php

namespace Database\Seeders;

use App\Const\RoleRecords;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        $password = 'Calzone2-Snaking2-Bonnet4-Tighten4';

        $users = [
            $this->seed(
                '01a1a052-c6a7-7d52-8a68-000000000001', 
                'admin', 
                'admin@email.com', 
                $password,
                RoleRecords::ROLES['registrar']['id']
            ),
            $this->seed(
                '01a1a052-c6a7-7d52-8a68-000000000002', 
                'prof', 
                'prof@email.com', 
                $password,
                RoleRecords::ROLES['professor']['id']
            ), 
        ];

        foreach ($users as $user)
        {
            User::query()->create([
                'name' => $user['name'],
                'email' => $user['email'],
                'password' => $user['password'],
            ]);
        }


    }

    private function seed(string $id, string $name, string $email, string $password, string $roleId): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => fake()->dateTime('now'),
            'role_id' => $roleId,
        ];
    }
}
