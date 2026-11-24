<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use App\Models\WorkloadSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DemoSchedulingInputsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $faculty = User::role('professor')->where(fn ($query) => $query->where('email', 'prof@email.com')
                ->orWhere('email', 'like', 'demo.%@example.test'))->orderBy('email')->pluck('id');
            $rooms = Room::query()->whereHas('building', fn ($query) => $query->where('name', 'IT Building'))
                ->whereIn('name', ['201', '202', '203', '205', 'CL 1', 'CL 2', 'CL 3'])
                ->with('roomType')->orderBy('name')->get();

            $courses = Course::query()->whereIn('course_code', [...WorkloadScheduleSeeder::courseCodes(), 'IT101', 'IT102', 'IT201'])
                ->orderBy('course_code')->get();
            foreach ($courses as $index => $course) {
                $entries = WorkloadSchedule::query()->forCourse($course->id)->get(['faculty_id', 'room_id']);
                $alternates = $faculty->slice($index % max(1, $faculty->count()))->concat($faculty)->unique()->take(4);
                if (! DB::table('faculty_courses')->where('course_id', $course->id)->exists()) {
                    foreach ($entries->pluck('faculty_id')->concat($alternates)->unique() as $id) {
                        DB::table('faculty_courses')->insertOrIgnore(['id' => Str::uuid(), 'course_id' => $course->id, 'faculty_id' => $id]);
                    }
                }

                if (! DB::table('course_rooms')->where('course_id', $course->id)->exists()) {
                    $suitable = $rooms->filter(fn (Room $room) => match ($room->roomType?->type) {
                        'lecture' => $course->lecture_minutes > 0,
                        'laboratory' => $course->laboratory_minutes > 0,
                        default => false,
                    });
                    foreach ($entries->pluck('room_id')->filter()->concat($suitable->pluck('id'))->unique()->values() as $priority => $id) {
                        DB::table('course_rooms')->insertOrIgnore(['id' => Str::uuid(), 'course_id' => $course->id,
                            'room_id' => $id, 'priority' => $priority + 1, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
            }

            foreach (AcademicTerm::query()->active()->where('academic_year', '2026-2027')->pluck('id') as $term) {
                foreach ($faculty as $id) {
                    $this->seedAvailability($term, 'faculty_id', $id);
                }
                foreach ($rooms->modelKeys() as $id) {
                    $this->seedAvailability($term, 'room_id', $id);
                }
            }
        });
    }

    private function seedAvailability(string $term, string $field, int|string $id): void
    {
        $resource = ['academic_term_id' => $term, $field => $id];
        if (DB::table('scheduling_windows')->where($resource)->exists()) {
            return;
        }

        $day = 'fri';
        $start = '18:00:00';
        $end = '19:00:00';
        $occupied = WorkloadSchedule::query()->forTerm($term)->where($field, $id)->where('day', $day)
            ->where('time_start', '<', $end)->where('time_end', '>', $start)->exists();
        $research = $field === 'faculty_id' && DB::table('research_blocks as block')
            ->join('research_activities as activity', 'activity.id', '=', 'block.research_activity_id')
            ->where('activity.academic_term_id', $term)->where('activity.faculty_id', $id)
            ->where('block.day', $day)->where('block.time_start', '<', $end)->where('block.time_end', '>', $start)->exists();
        if (! $occupied && ! $research) {
            DB::table('scheduling_windows')->insert($resource + [
                'kind' => 'unavailable', 'day' => $day, 'time_start' => $start, 'time_end' => $end,
            ]);
        }
    }
}
