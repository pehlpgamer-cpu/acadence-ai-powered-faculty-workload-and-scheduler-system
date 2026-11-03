<?php

namespace Database\Seeders;

use App\Models\WorkloadSchedule;
use Illuminate\Database\Seeder;

class WorkloadScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $schedules = [

        ];

        foreach ($schedules as $schedule) {
            WorkloadSchedule::factory()->create([
                'is_on_site' => $schedule['is_on_site'],
                'time_start' => $schedule['time_start'],
                'time_end' => $schedule['time_end'],
                'day' => $schedule['day'],
                'workload_type_id' => $schedule['workload_type_id'],
                'faculty_id' => $schedule['faculty_id'],
                'course_id' => $schedule['course_id'],
                'room_id' => $schedule['room_id'],
            ]);
        }
    }

    private function seed(
        bool $is_on_site,
        string $time_start,
        string $time_end,
        string $day,
        string $workload_type_id,
        string $faculty_id,
        ?string $course_id = null,
        ?string $room_id = null
    ): array {
        return [
            'is_on_site' => $is_on_site,
            'time_start' => $time_start,
            'time_end' => $time_end,
            'day' => $day,
            'workload_type_id' => $workload_type_id,
            'faculty_id' => $faculty_id,
            'course_id' => $course_id,
            'room_id' => $room_id,
        ];
    }
}

