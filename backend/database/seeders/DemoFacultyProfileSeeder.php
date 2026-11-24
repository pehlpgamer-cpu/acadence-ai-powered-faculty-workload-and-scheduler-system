<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Const\RoleRecords;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoFacultyProfileSeeder extends Seeder
{
    public function run(): void
    {
        // Fictional profile details for the accounts created by the demo seeders.
        $profiles = [
            'prof@email.com' => ['Paolo', 'Santos', 'Reyes', 'Information Technology', '1986-02-17', 'Male', 18, 3],
            'demo.social@example.test' => ['Alex', 'Mendoza', 'Rivera', 'Social Sciences', '1988-03-14', 'Non-binary', 18, 5],
            'demo.melendres@example.test' => ['Ulysses', 'Cruz', 'Melendres', 'Software Engineering', '1987-06-21', 'Male', 18, 3],
            'demo.rodriguez@example.test' => ['Ernesto', 'Lim', 'Rodriguez', 'Computer Networks', '1985-10-09', 'Male', 18, 2],
            'demo.binay@example.test' => ['Gabriela', 'Ramos', 'Binay', 'Computing Research', '1984-01-25', 'Female', 15, 4],
            'demo.cabrera@example.test' => ['Carlos', 'Garcia', 'Cabrera', 'Systems Integration', '1981-07-12', 'Male', 12, 5],
            'demo.deguzman@example.test' => ['Patricia', 'Lee', 'De Guzman', 'Web Systems and Technologies', '1982-09-03', 'Female', 12, 5],
            'demo.reyes@example.test' => ['Ariana', 'Navarro', 'Reyes', 'Information Systems', '1991-05-16', 'Female', 15, 4],
            'demo.mendoza@example.test' => ['Leo', 'Villanueva', 'Mendoza', 'Data Management', '1990-02-08', 'Male', 18, 2],
            'demo.santos@example.test' => ['Mika', 'Aquino', 'Santos', 'Human-Computer Interaction', '1993-11-27', 'Female', 18, 1],
        ];

        $genders = Gender::query()->pluck('id', 'gender');
        DB::transaction(function () use ($profiles, $genders): void {
            $members = User::role(RoleRecords::ROLES['professor']['name'])
                ->whereIn('email', array_keys($profiles))->orderBy('id')->lockForUpdate()->get();

            foreach ($members as $member) {
                [$first, $middle, $last, $major, $birth, $gender, $hours, $priority] = $profiles[$member->email];
                $defaults = [
                    'first_name' => $first,
                    'middle_name' => $middle,
                    'last_name' => $last,
                    'major' => $major,
                    'birth_date' => $birth,
                    'gender_id' => $genders->get($gender),
                    'approved_at' => '2026-08-01 00:00:00',
                ];
                $changes = array_filter($defaults, fn ($value, string $field) => $value !== null && blank($member->$field), ARRAY_FILTER_USE_BOTH);
                // Zero is the migration default. Keep it if the account already has profile data.
                if (blank($member->first_name) && blank($member->last_name)) {
                    if ($member->workload_hours === 0) {
                        $changes['workload_hours'] = $hours;
                    }
                    if ($member->overload_priority === 0) {
                        $changes['overload_priority'] = $priority;
                    }
                }

                if ($changes !== []) {
                    // Fill profile fields without rewriting instructor labels used by the demo timetable.
                    DB::table('users')->where('id', $member->id)->update($changes + ['updated_at' => now()]);
                }
            }
        }, 2);
    }
}
