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
            BuildingSeeder::class,
            // CollegeSectionSeeder::class, //! error???
            CourseRoomSeeder::class,
            CourseSeeder::class,
            FacultyCourseSeeder::class,
            GenderSeeder::class,
            RoleSeeder::class,
            RoomSeeder::class,
            RoomTypeSeeder::class,
            UserRoleSeeder::class,
            UserSeeder::class,
            WorkloadScheduleSeeder::class,
            WorkloadTypeSeeder::class,
        ]);
    }
}
