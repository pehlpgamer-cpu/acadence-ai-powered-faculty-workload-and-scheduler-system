<?php

namespace Database\Seeders;

use App\Models\Gender;
use Illuminate\Database\Seeder;

class GenderSeeder extends Seeder
{
    public function run(): void
    {
        $genders = [
            $this->seed('01a19e7a-0800-7c43-8a10-000000000001', 'Male'),
            $this->seed('01a19e7a-0800-7c43-8a10-000000000002', 'Female'),
            $this->seed('01a19e7a-0800-7c43-8a10-000000000003', 'Non-binary'),
            $this->seed('01a19e7a-0800-7c43-8a10-000000000004', 'Prefer not to say'),
        ];

        foreach ($genders as $gender) {
            Gender::withTrashed()->firstOrCreate(
                ['gender' => $gender['gender']],
                ['id' => $gender['id']],
            );
        }
    }

    private function seed(string $id, string $gender): array
    {
        return [
            'id' => $id,
            'gender' => $gender,
        ];
    }
}