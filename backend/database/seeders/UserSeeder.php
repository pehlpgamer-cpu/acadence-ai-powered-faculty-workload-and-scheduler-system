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
        $password = 'Password-1234567890';
        $users = [
            $this->seed('admin', 'admin@email.com', $password),
            $this->seed('faculty', 'faculty@email.com', $password), 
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

    private function seed(string $name, string $email, string $password): array
    {
        return [
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => fake()->dateTime('now')
        ];
    }
}
