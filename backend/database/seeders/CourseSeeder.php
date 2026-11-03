<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
            $this->seed('0192f8a0-7b31-7c41-8f00-000000000001', 'IT101', 'Intro to Computing', 54, 3, 3, 1, 1),
            $this->seed('0192f8a0-7b31-7c41-8f00-000000000002', 'IT102', 'Programming Basics', 54, 3, 3, 1, 1),
            $this->seed('0192f8a0-7b31-7c41-8f00-000000000003', 'IT201', 'Data Structures', 54, 3, 3, 2, 2),
        ];

        foreach ($courses as $course) {
            Course::factory()->create([
                'id' => $course['id'],
                'course_code' => $course['course_code'],
                'course_description' => $course['course_description'],
                'total_hours' => $course['total_hours'],
                'weekly_hours' => $course['weekly_hours'],
                'units' => $course['units'],
                'semester' => $course['semester'],
                'college_year' => $course['college_year'],
            ]);
        }
    }

    private function seed(
        string $id,
        string $course_code,
        string $course_description,
        int $total_hours,
        int $weekly_hours,
        int $units,
        int $semester,
        int $college_year
    ): array {
        return [
            'id' => $id,
            'course_code' => $course_code,
            'course_description' => $course_description,
            'total_hours' => $total_hours,
            'weekly_hours' => $weekly_hours,
            'units' => $units,
            'semester' => $semester,
            'college_year' => $college_year,
        ];
    }
}