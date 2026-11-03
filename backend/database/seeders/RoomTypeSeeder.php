<?php

namespace Database\Seeders;

use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            $this->seed('01a19e7a-0800-7c43-8a30-000000000001', 'laboratory'),
            $this->seed('01a19e7a-0800-7c43-8a30-000000000002', 'lecture'),
            $this->seed('01a19e7a-0800-7c43-8a30-000000000003', 'other'),
        ];

        foreach ($types as $type) {
            RoomType::query()->create([
                'id' => $type['id'],
                'type' => $type['type'],
            ]);
        }
    }

    private function seed(string $id, string $type): array
    {
        return [
            'id' => $id,
            'type' => $type,
        ];
    }
}