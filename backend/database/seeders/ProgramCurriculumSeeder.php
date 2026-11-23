<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CurriculumVersion;
use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProgramCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $program = Program::query()->where('code', 'BSIT')->first();
        if ($program === null) {
            return;
        }

        $version = CurriculumVersion::query()->firstOrCreate(
            ['program_id' => $program->id, 'version' => 1],
            ['name' => 'Initial curriculum', 'status' => 'published'],
        );
        if (! $version->wasRecentlyCreated) {
            return;
        }

        $courses = Course::query()->whereIn('course_code', ['IT101', 'IT102', 'IT201'])->pluck('id', 'course_code');

        foreach ([
            ['IT101', 1, 1],
            ['IT102', 1, 1],
            ['IT201', 2, 2],
        ] as [$code, $year, $semester]) {
            if ($courses->has($code)) {
                DB::table('curriculum_placements')->insertOrIgnore([
                    'curriculum_version_id' => $version->id,
                    'course_id' => $courses->get($code),
                    'college_year' => $year,
                    'semester' => $semester,
                ]);
            }
        }
    }
}
