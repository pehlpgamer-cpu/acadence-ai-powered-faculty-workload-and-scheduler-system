<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
            $this->seed('01a1a052-c6a7-7d52-8a68-000000000001', 'admin', 'admin@email.com', $password),
            $this->seed('01a1a052-c6a7-7d52-8a68-000000000002', 'faculty', 'faculty@email.com', $password), 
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

    private function seed(string $id, string $name, string $email, string $password): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => fake()->dateTime('now')
        ];
    }
}
