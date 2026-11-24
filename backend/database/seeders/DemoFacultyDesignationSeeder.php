<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\FacultyDesignation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoFacultyDesignationSeeder extends Seeder
{
    public function run(): void
    {
        $faculty = User::role('professor')->where(fn ($query) => $query->where('email', 'prof@email.com')
            ->orWhere('email', 'like', 'demo.%@example.test'))->pluck('id', 'email')
            ->mapWithKeys(fn ($id, $email) => [$email === 'prof@email.com' ? 'prof' : substr($email, 5, -13) => $id]);
        foreach (AcademicTerm::query()->active()->where('academic_year', '2026-2027')->get() as $term) {
            DB::transaction(fn () => $this->assign($term, $faculty->all()));
        }
    }

    private function assign(AcademicTerm $term, array $faculty): void
    {
        $actor = User::query()->where('email', 'admin@email.com')->firstOrFail();

        // Fictional limits accommodate the seeded timetable and research workload.
        foreach ([
            ['Demo Instructor', 'Instructor I', 12, 3, ['social', 'melendres', 'rodriguez', 'santos', 'mendoza', 'prof']],
            ['Demo Research Coordinator', 'Assistant Professor I', 9, 4, ['binay', 'reyes']],
            ['Demo Program Coordinator', 'Associate Professor I', 6, 2, ['cabrera', 'deguzman']],
        ] as [$oldName, $name, $teaching, $research, $members]) {
            $designation = FacultyDesignation::query()->where('name', $oldName)->first();
            if ($designation !== null) {
                if (FacultyDesignation::query()->where('name', $name)->exists()) {
                    throw new \RuntimeException("Cannot rename {$oldName}: {$name} already exists.");
                }
                $designation->update(['name' => $name]);
            } else {
                $designation = FacultyDesignation::query()->firstOrCreate(['name' => $name]);
            }
            DB::table('faculty_designation_assignments')->where('faculty_designation_id', $designation->id)
                ->where('academic_term_id', $term->id)->where('designation_name', $oldName)
                ->update(['designation_name' => $name]);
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
                if (! isset($faculty[$member])) {
                    continue;
                }
                DB::table('faculty_designation_assignments')->insertOrIgnore($policyKey + [
                    'faculty_id' => $faculty[$member],
                    'designation_name' => $name,
                ]);
            }
        }
    }
}
