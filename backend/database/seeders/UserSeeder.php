<?php

namespace Database\Seeders;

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
        $roleIds = [
            'professor' => '01a19e7a-0800-7c43-8a20-000000000002',
            'registrar' => '',
        ];
        $password = 'Calzone2-Snaking2-Bonnet4-Tighten4';

        $users = [
            $this->seed(
                '01a1a052-c6a7-7d52-8a68-000000000001', 
                'admin', 
                'admin@email.com', 
                $password,
                $roleIds['registrar']
            ),
            $this->seed(
                '01a1a052-c6a7-7d52-8a68-000000000002', 
                'faculty', 
                'faculty@email.com', 
                $password,
                $roleIds['professor']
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
