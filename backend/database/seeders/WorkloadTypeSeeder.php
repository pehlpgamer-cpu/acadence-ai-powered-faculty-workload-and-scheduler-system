<?php

namespace Database\Seeders;

use App\Models\WorkloadType;
use Illuminate\Database\Seeder;

class WorkloadTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            $this->seed('01a19e7a-0800-7c43-8a40-000000000001', 'consultation'),
            $this->seed('01a19e7a-0800-7c43-8a40-000000000002', 'lecture'),
            $this->seed('01a19e7a-0800-7c43-8a40-000000000003', 'laboratory'),
            $this->seed('01a19e7a-0800-7c43-8a40-000000000004', 'research'),
            $this->seed('01a19e7a-0800-7c43-8a40-000000000005', 'extension'),
            $this->seed('01a19e7a-0800-7c43-8a40-000000000006', 'other'),
        ];

        foreach ($types as $type) {
            WorkloadType::query()->create([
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