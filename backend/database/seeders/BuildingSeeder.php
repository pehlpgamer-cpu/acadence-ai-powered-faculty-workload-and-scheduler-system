<?php

namespace Database\Seeders;

use App\Models\Building;
use Illuminate\Database\Seeder;

class BuildingSeeder extends Seeder
{
    public function run(): void
    {
        $buildings = [
            $this->seed('0192f8a0-7b31-7c21-8d00-000000000001', 'IT Building', 2, 7),
            $this->seed('0192f8a0-7b31-7c21-8d00-000000000002', 'Fisheries', 6, 40),
            $this->seed('0192f8a0-7b31-7c21-8d00-000000000003', 'CAS', 2, 24),
            $this->seed('0192f8a0-7b31-7c21-8d00-000000000004', 'HM building', 5, 32),
            $this->seed('0192f8a0-7b31-7c21-8d00-000000000005', 'nameless building 001', 3, 15),
            $this->seed('0192f8a0-7b31-7c21-8d00-000000000006', 'nameless building 002', 1, 7),
        ];

        foreach ($buildings as $building) {
            Building::query()->firstOrCreate(['name' => $building['name']], [
                'id' => $building['id'],
                'name' => $building['name'],
                'floors' => $building['floors'],
                'rooms' => $building['rooms'],
                'google_map_link' => $building['google_map_link'],
            ]);
        }
    }

    private function seed(
        string $id,
        string $name,
        int $floors,
        int $rooms,
        ?string $google_map_link = null
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'floors' => $floors,
            'rooms' => $rooms,
            'google_map_link' => $google_map_link,
        ];
    }
}