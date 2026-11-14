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
                'admin',
                'admin@email.com',
                $password,
                RoleRecords::ROLES['registrar']['name']
            ),
            $this->seed(
                'prof',
                'prof@email.com',
                $password,
                RoleRecords::ROLES['professor']['name']
            ),
        ];

        foreach ($users as $user) {
            $model = User::query()->create([
                'name' => $user['name'],
                'email' => $user['email'],
                'password' => $user['password'],
            ]);

            $model->assignRole($user['role']);
        }

    }

    private function seed(string $name, string $email, string $password, string $role): array
    {
        return [
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => fake()->dateTime('now'),
            'role' => $role,
        ];
    }
}
