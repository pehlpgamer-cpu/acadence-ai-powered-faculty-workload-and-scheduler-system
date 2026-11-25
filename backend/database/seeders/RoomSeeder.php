<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [

        ];

        foreach ($rooms as $room) {
            Room::query()->firstOrCreate(['id' => $room['id']], [
                'id' => $room['id'],
                'name' => $room['name'],
                'room_type_id' => $room['room_type_id'],
                'building_id' => $room['building_id'],
            ]);
        }
    }

    private function seed(
        string $id,
        string $name,
        string $room_type_id,
        string $building_id
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'room_type_id' => $room_type_id,
            'building_id' => $building_id,
        ];
    }
}