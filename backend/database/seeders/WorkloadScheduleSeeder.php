<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Building;
use App\Models\CollegeSection;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use App\Services\ScheduleValidation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkloadScheduleSeeder extends Seeder
{
    // Screenshot timings follow the colored blocks. Unlabeled rooms, the abbreviated
    // Friday research methods block, and ITE 311's blank units use demo assumptions.
    private const COURSES = [
        ['F3', 'Soc Sci 114', 'The Contemporary World', 3, 'social', [
            ['mon', '10:30', '12:00', '202'], ['fri', '10:30', '12:00', '202'],
        ]],
        ['F3', 'ITC 311', 'Application Development and Emerging Technologies', 3, 'melendres', [
            ['tue', '13:00', '16:00', '201'], ['thu', '13:00', '15:00', 'CL 1'],
        ]],
        ['F3', 'ITP 311', 'Networking 2', 3, 'rodriguez', [
            ['mon', '13:00', '18:00', '201'],
        ]],
        ['F3', 'ITP 312', 'IT Research Methods', 3, 'binay', [
            ['tue', '16:00', '17:30', '201'], ['fri', '13:00', '14:30', '203'],
        ]],
        ['F3', 'ITP 313', 'Event Driven Programming', 3, 'cabrera', [
            ['tue', '07:30', '10:30', '205'], ['thu', '07:30', '09:30', 'CL 1'],
        ]],
        ['F3', 'ITP 314', 'Systems Integration & Architecture 1', 3, 'cabrera', [
            ['wed', '13:00', '16:00', 'CL 2'], ['wed', '16:00', '18:00', 'CL 2'],
        ]],
        ['F3', 'ITE 311', 'Web Systems and Technologies 2', 3, 'deguzman', [
            ['wed', '07:30', '10:30', 'CL 1'], ['fri', '07:30', '09:30', 'CL 1'],
        ]],
        // Fictional offerings for the other third-year sections.
        ['F1', 'ITE 315', 'Cloud Application Development', 3, 'reyes', [
            ['mon', '08:00', '10:00', '203'], ['thu', '10:00', '13:00', 'CL 3'],
        ]],
        ['F1', 'ITE 316', 'User Experience Design', 3, 'santos', [
            ['tue', '10:30', '12:00', '202'], ['fri', '10:30', '12:00', '203'],
        ]],
        ['F2', 'ITE 317', 'Data Visualization', 3, 'mendoza', [
            ['mon', '10:00', '12:00', '203'], ['wed', '13:00', '16:00', 'CL 3'],
        ]],
        ['F2', 'ITE 318', 'Software Quality Assurance', 3, 'reyes', [
            ['tue', '08:30', '10:00', '202'], ['fri', '08:30', '10:00', '202'],
        ]],
        ['F1', 'ITE 319', 'Mobile Interface Engineering', 3, 'santos', [
            ['mon', '13:00', '14:30', '202'], ['wed', '10:30', '12:00', '202'],
        ]],
        ['F1', 'ITE 320', 'Technology Project Management', 3, 'mendoza', [
            ['tue', '13:00', '14:30', '203'], ['thu', '13:00', '14:30', '202'],
        ]],
        ['F2', 'ITE 321', 'Enterprise Data Management', 3, 'reyes', [
            ['mon', '13:00', '14:30', '203'], ['wed', '10:30', '12:00', 'CL 3'],
        ]],
        ['F2', 'ITE 322', 'Digital Product Analytics', 3, 'santos', [
            ['tue', '14:30', '16:00', '202'], ['thu', '14:30', '16:00', '203'],
        ]],

    ];

    public static function courseCodes(): array
    {
        return array_column(self::COURSES, 1);
    }

    public function run(): void
    {
        $term = AcademicTerm::query()->active()->where('academic_year', '2026-2027')
            ->where('semester', 1)->first();

        if ($term === null) {
            return;
        }

        DB::transaction(fn () => $this->seedTimetable($term));
    }

    private function seedTimetable(AcademicTerm $term): void
    {
        $building = Building::query()->where('name', 'IT Building')->firstOrFail();
        $roomTypes = RoomType::query()->pluck('id', 'type');
        $workloadTypes = WorkloadType::query()->pluck('id', 'type');

        $rooms = [];
        foreach (['201', '205', 'CL 1', 'CL 2', '202', '203', 'CL 3'] as $name) {
            $rooms[$name] = Room::query()->firstOrCreate(
                ['name' => $name, 'building_id' => $building->id],
                ['room_type_id' => $roomTypes[str_starts_with($name, 'CL') ? 'laboratory' : 'lecture'], 'capacity' => 45],
            )->id;
        }

        // Visible instructor labels are expanded only where needed. All accounts are demo accounts.
        $facultyNames = [
            'social' => 'Instructor X',
            'melendres' => 'Melendres, U.',
            'rodriguez' => 'Rodriguez, Er.',
            'binay' => 'Binay, G.',
            'cabrera' => 'Cabrera, C.',
            'deguzman' => 'De Guzman, P.',
            'reyes' => 'Ariana Reyes',
            'mendoza' => 'Leo Mendoza',
            'santos' => 'Mika Santos',
        ];
        $faculty = [];
        foreach ($facultyNames as $key => $name) {
            $user = User::query()->firstOrCreate(
                ['email' => "demo.{$key}@example.test"],
                ['name' => $name, 'password' => Str::random(48)],
            );
            $user->assignRole('professor');
            $faculty[$key] = $user->id;
        }

        $sections = CollegeSection::query()->where('academic_term_id', $term->id)->where('college_year', 3)
            ->whereHas('program', fn ($query) => $query->where('code', 'BSIT'))->pluck('id', 'section_code');

        foreach (self::COURSES as [$section, $code, $description, $units, $instructor, $meetings]) {
            $minutes = ['lecture' => 0, 'laboratory' => 0];
            foreach ($meetings as [, $start, $end, $room]) {
                $minutes[str_starts_with($room, 'CL') ? 'laboratory' : 'lecture'] +=
                    (int) ((strtotime($end) - strtotime($start)) / 60);
            }

            $course = Course::query()->firstOrCreate(['course_code' => $code], [
                'course_description' => $description,
                'lecture_minutes' => $minutes['lecture'],
                'laboratory_minutes' => $minutes['laboratory'],
                'total_minutes' => array_sum($minutes) * 18,
                'units' => $units,
                'semester' => 1,
                'college_year' => 3,
            ]);
            $offering = CourseOffering::query()->firstOrCreate([
                'academic_term_id' => $term->id,
                'course_id' => $course->id,
                'college_section_id' => $sections[$section],
            ]);

            foreach ($meetings as [$day, $start, $end, $room]) {
                $identity = [
                    'academic_term_id' => $term->id,
                    'course_offering_id' => $offering->id,
                    'day' => $day,
                    'time_start' => $start.':00',
                    'time_end' => $end.':00',
                ];
                if (WorkloadSchedule::query()->where($identity)->exists()) {
                    continue;
                }

                $entry = new WorkloadSchedule($identity + [
                    'is_on_site' => true,
                    'course_id' => $course->id,
                    'faculty_id' => $faculty[$instructor],
                    'room_id' => $rooms[$room],
                    'workload_type_id' => $workloadTypes[str_starts_with($room, 'CL') ? 'laboratory' : 'lecture'],
                ]);
                ScheduleValidation::validate($entry);
                $entry->save();
            }
        }
    }
}
