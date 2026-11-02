<?php

namespace Database\Seeders;

use App\Models\Building;

use Illuminate\Database\Seeder;

class BuildingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buildings = [
            $this->seed('IT Building', 2, 7),
            $this->seed('Fisheries', 6, 40),
            $this->seed('CAS', 2, 24),
            $this->seed('HM building', 5, 32),
            $this->seed('nameless building 001', 3, 15),
            $this->seed('nameless building 002', 1, 7),

        ];

        foreach ($buildings as $building)
        {
            Building::factory()->create([
                'name' => $building['name'],
                'floors' => $building['floors'],
                'rooms' => $building['rooms'],
                'google_map_link' => $building['google_map_link'],
            ]);
        }
    
    }

    private function seed(string $name, int $floors, int $rooms, ?string $google_map_link = null): array
    {
        return [
            'name' => $name,
            'floors' => $floors,
            'rooms' => $rooms,
            'google_map_link' => $google_map_link,
        ];
    }
}
