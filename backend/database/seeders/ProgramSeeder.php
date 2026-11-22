<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            ['code' => 'BSIT', 'name' => 'BS Information Technology'],
            ['code' => 'BSCS', 'name' => 'BS Computer Science'],
            ['code' => 'BSIS', 'name' => 'BS Information Systems'],
        ];

        foreach ($programs as $program) {
            Program::query()->firstOrCreate(['code' => $program['code']], $program);
        }
    }
}
