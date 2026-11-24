<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Roles and permissions first: UserSeeder assigns roles.
            RolePermissionSeeder::class,
            AcademicTermSeeder::class,
            ProgramSeeder::class,
            BuildingSeeder::class,
            CourseRoomSeeder::class,
            CourseSeeder::class,
            ProgramCurriculumSeeder::class,
            CollegeSectionSeeder::class,
            CourseOfferingSeeder::class,
            FacultyCourseSeeder::class,
            GenderSeeder::class,
            RoomSeeder::class,
            RoomTypeSeeder::class,
            UserSeeder::class,
            WorkloadTypeSeeder::class,
            WorkloadScheduleSeeder::class,
            DemoFacultyProfileSeeder::class,
            DemoFacultyDesignationSeeder::class,
            DemoSchedulingInputsSeeder::class,
        ]);
    }
}
