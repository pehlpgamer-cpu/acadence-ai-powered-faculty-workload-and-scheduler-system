<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Building;
use App\Models\CollegeSection;
use App\Models\CurriculumVersion;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\FacultyDesignation;
use App\Models\Program;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Models\WorkloadType;
use App\Services\ScheduleValidation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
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

        // Fictional fourth section.
        ['F4', 'ITE 323', 'Secure Application Design', 3, 'deguzman', [
            ['mon', '08:00', '09:30', 'CL 2'], ['thu', '15:00', '16:30', 'CL 2'],
        ]],
        ['F4', 'ITE 324', 'IT Service Management', 3, 'melendres', [
            ['wed', '10:30', '12:00', '203'], ['fri', '15:00', '16:30', '202'],
        ]],
        ['F4', 'ITE 325', 'Applied Data Analytics', 3, 'mendoza', [
            ['fri', '09:00', '12:00', '205'],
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

        $program = Program::query()->where('code', 'BSIT')->firstOrFail();
        $curriculumId = CurriculumVersion::query()->where('program_id', $program->id)->where('version', 1)->value('id');
        $sections = [];
        foreach (['F1', 'F2', 'F3', 'F4'] as $index => $code) {
            $sections[$code] = CollegeSection::query()->firstOrCreate([
                'academic_term_id' => $term->id,
                'program_id' => $program->id,
                'college_year' => 3,
                'section_code' => $code,
            ], ['section_number' => $index + 1, 'student_quantity' => 40, 'curriculum_version_id' => $curriculumId])->id;
        }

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
            ]);
            $offering = CourseOffering::query()->firstOrCreate([
                'course_id' => $course->id,
                'college_section_id' => $sections[$section],
            ], ['exception_reason' => 'Section-specific demo timetable.']);

            foreach ($meetings as [$day, $start, $end, $room]) {
                $identity = [
                    'academic_term_id' => $term->id,
                    'course_offering_id' => $offering->id,
                    'day' => $day,
                    'time_start' => $start.':00',
                    'time_end' => $end.':00',
                ];
                $this->seedEntry($identity, [
                    'is_on_site' => true,
                    'course_id' => $course->id,
                    'faculty_id' => $faculty[$instructor],
                    'room_id' => $rooms[$room],
                    'workload_type_id' => $workloadTypes[str_starts_with($room, 'CL') ? 'laboratory' : 'lecture'],
                ]);
            }
        }

        $this->seedFacultyWorkload($term, $faculty, $workloadTypes);
    }

    private function seedEntry(array $identity, array $attributes): void
    {
        $term = $identity['academic_term_id'];
        $lookup = array_diff_key($identity, ['academic_term_id' => true]);
        if (! WorkloadSchedule::query()->forTerm($term)->where($lookup)->exists()) {
            $entry = new WorkloadSchedule($identity + $attributes);
            ScheduleValidation::validate($entry);
            $entry->save();
        }
    }

    private function seedFacultyWorkload(AcademicTerm $term, array $faculty, Collection $types): void
    {
        $actor = User::query()->where('email', 'admin@email.com')->firstOrFail();

        // Fictional limits accommodate the seeded timetable and research workload.
        foreach ([
            ['Demo Instructor', 12, 3, ['social', 'melendres', 'rodriguez', 'santos', 'mendoza']],
            ['Demo Research Coordinator', 9, 4, ['binay', 'reyes']],
            ['Demo Program Coordinator', 6, 2, ['cabrera', 'deguzman']],
        ] as [$name, $teaching, $research, $members]) {
            $designation = FacultyDesignation::query()->firstOrCreate(['name' => $name]);
            $policyKey = ['academic_term_id' => $term->id, 'faculty_designation_id' => $designation->id];
            if (! DB::table('workload_policy_revisions')->where($policyKey)->exists()) {
                DB::table('workload_policy_revisions')->insert($policyKey + [
                    'changed_by' => $actor->id,
                    'teaching_limit' => $teaching,
                    'research_limit' => $research,
                    'teaching_unit' => 'credits',
                    'research_unit' => 'credits',
                    'teaching_per_course_unit' => 1,
                    'created_at' => now(),
                ]);
            }

            foreach ($members as $member) {
                DB::table('faculty_designation_assignments')->insertOrIgnore($policyKey + [
                    'faculty_id' => $faculty[$member],
                    'designation_name' => $name,
                ]);
            }
        }

        foreach ([
            ['melendres', 'consultation', 'mon', '09:00:00', '10:00:00'],
            ['deguzman', 'consultation', 'tue', '11:00:00', '12:00:00'],
            ['rodriguez', 'extension', 'wed', '09:00:00', '10:30:00'],
            ['santos', 'other', 'fri', '13:00:00', '14:00:00'],
        ] as [$member, $type, $day, $start, $end]) {
            $this->seedEntry([
                'academic_term_id' => $term->id,
                'faculty_id' => $faculty[$member],
                'workload_type_id' => $types[$type],
                'course_offering_id' => null,
                'day' => $day,
                'time_start' => $start,
                'time_end' => $end,
            ], ['is_on_site' => false]);
        }

        foreach ([
            ['binay', 'Demo capstone outcomes study', 4, 'mon', '09:00:00', '11:00:00'],
            ['reyes', 'Demo cloud lab usage study', 2, 'wed', '13:00:00', '14:30:00'],
            ['mendoza', 'Demo student analytics study', 1, 'thu', '09:00:00', '10:30:00'],
            ['cabrera', 'Demo systems integration evaluation', 2, 'fri', '14:00:00', '15:30:00'],
        ] as [$member, $title, $credits, $day, $start, $end]) {
            $identity = ['academic_term_id' => $term->id, 'faculty_id' => $faculty[$member]];
            $activity = $identity + ['title' => $title];
            if (DB::table('research_activities')->where($activity)->exists()) {
                continue;
            }

            $block = ['day' => $day, 'time_start' => $start, 'time_end' => $end];
            ScheduleValidation::validate(new WorkloadSchedule($identity + $block + ['is_on_site' => false]));
            $id = DB::table('research_activities')->insertGetId($activity + [
                'credited_workload' => $credits, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('research_blocks')->insert($block + ['research_activity_id' => $id]);
        }
    }
}
