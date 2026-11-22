<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        // [id, code, description, lecture min/week, lab min/week, total min, units, semester, year]
        $courses = [
            ['0192f8a0-7b31-7c41-8f00-000000000001', 'IT101', 'Introduction to Computing', 120, 180, 5400, 3, 1, 1],
            ['0192f8a0-7b31-7c41-8f00-000000000002', 'IT102', 'Computer Programming 1', 120, 180, 5400, 3, 1, 1],
            ['0192f8a0-7b31-7c41-8f00-000000000003', 'IT201', 'Data Structures and Algorithms', 180, 0, 3240, 3, 2, 2],
        ];

        foreach ($courses as [$id, $code, $description, $lecture, $laboratory, $total, $units, $semester, $year]) {
            Course::query()->firstOrCreate(['id' => $id], [
                'course_code' => $code,
                'course_description' => $description,
                'lecture_minutes' => $lecture,
                'laboratory_minutes' => $laboratory,
                'total_minutes' => $total,
                'units' => $units,
                'semester' => $semester,
                'college_year' => $year,
            ]);
        }
    }
}
