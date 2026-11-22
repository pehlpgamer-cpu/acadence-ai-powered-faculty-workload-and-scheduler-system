<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'RM '.fake()->unique()->numberBetween(100, 999),
            'capacity' => fake()->numberBetween(20, 60),
            'room_type_id' => RoomType::factory(),
            'building_id' => Building::factory(),
        ];
    }
}
