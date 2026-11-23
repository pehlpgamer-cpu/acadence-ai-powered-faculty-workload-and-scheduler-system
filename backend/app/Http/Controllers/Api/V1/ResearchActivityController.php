<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\SaveResearchActivityRequest;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Permissions\V1\Abilities;
use App\Services\ResearchActivities;
use App\Services\ScheduleValidation;
use App\Services\ScheduleVersions;
use App\Services\WorkloadPolicies;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ResearchActivityController
{
    public function store(SaveResearchActivityRequest $request, AcademicTerm $academicTerm, User $user): JsonResponse
    {
        return response()->json(['id' => $this->save($request, $academicTerm, $user, null)], 201);
    }

    public function update(SaveResearchActivityRequest $request, AcademicTerm $academicTerm, User $user, int $activity): JsonResponse
    {
        $this->save($request, $academicTerm, $user, $activity);

        return response()->json(null, 204);
    }

    public function destroy(AcademicTerm $academicTerm, User $user, int $activity): JsonResponse
    {
        Gate::authorize(Abilities::RESEARCH_ACTIVITIES_MANAGE);

        DB::transaction(function () use ($academicTerm, $user, $activity): void {
            $this->lockTerm($academicTerm);
            abort_unless(ResearchActivities::forFaculty($academicTerm->id, $user->id)->where('id', $activity)->delete(), 404);
        }, 2);

        return response()->json(null, 204);
    }

    private function save(SaveResearchActivityRequest $request, AcademicTerm $term, User $user, ?int $id): int
    {
        abort_unless($user->hasRole(RoleRecords::ROLES['professor']['name']), 404);

        return DB::transaction(function () use ($request, $term, $user, $id): int {
            $this->lockTerm($term);
            $this->researchAssessment($request, $term, $user, $id);
            $attributes = [...$request->safe()->except('blocks'), 'updated_at' => now()];

            if ($id === null) {
                $id = DB::table('research_activities')->insertGetId([
                    ...$attributes, 'academic_term_id' => $term->id, 'faculty_id' => $user->id, 'created_at' => now(),
                ]);
            } else {
                $activity = ResearchActivities::forFaculty($term->id, $user->id)->where('id', $id);
                abort_unless($activity->exists(), 404);
                $activity->update($attributes);
                DB::table('research_blocks')->where('research_activity_id', $id)->delete();
            }

            $this->validateBlocks($request, $term, $user, $id);
            foreach ($request->validated('blocks') as $block) {
                DB::table('research_blocks')->insert([...$block, 'research_activity_id' => $id]);
            }

            return $id;
        }, 2);
    }

    public function preview(SaveResearchActivityRequest $request, AcademicTerm $academicTerm, User $user, ?int $activity = null): JsonResponse
    {
        abort_unless($user->hasRole(RoleRecords::ROLES['professor']['name']), 404);
        $this->validateBlocks($request, $academicTerm, $user, $activity);

        return response()->json($this->researchAssessment($request, $academicTerm, $user, $activity));
    }

    private function researchAssessment(SaveResearchActivityRequest $request, AcademicTerm $academicTerm, User $user, ?int $activity): array
    {
        $activities = ResearchActivities::forFaculty($academicTerm->id, $user->id);
        if ($activity !== null) {
            abort_unless((clone $activities)->where('id', $activity)->exists(), 404);
            $activities->where('id', '!=', $activity);
        }
        $policy = WorkloadPolicies::facultyPolicy($academicTerm->id, $user->id);
        $actual = number_format((float) $activities->sum('credited_workload') + (float) $request->validated('credited_workload'), 2, '.', '');

        $assessment = $policy ? WorkloadPolicies::assess($actual, (string) $policy->research_limit) : null;
        WorkloadPolicies::assertWithinLimit($assessment, 'credited_workload', 'Research workload');

        return ['unit' => $policy?->research_unit, 'assessment' => $assessment];
    }

    private function validateBlocks(SaveResearchActivityRequest $request, AcademicTerm $term, User $user, ?int $activity): void
    {
        $seen = [];
        foreach ($request->validated('blocks') as $i => $block) {
            foreach ($seen[$block['day']] ?? [] as $other) {
                if ($other['time_start'] < $block['time_end'] && $other['time_end'] > $block['time_start']) {
                    throw ValidationException::withMessages(["blocks.$i" => 'Research blocks overlap on '.$block['day'].' at '.$block['time_start'].'.']);
                }
            }
            $seen[$block['day']][] = $block;
            try {
                ScheduleValidation::validate(new WorkloadSchedule([...$block, 'academic_term_id' => $term->id,
                    'faculty_id' => $user->id, 'is_on_site' => false]), null, $activity);
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages(["blocks.$i" => collect($exception->errors())->flatten()->first()]);
            }
        }
    }

    private function lockTerm(AcademicTerm $term): void
    {
        ScheduleVersions::draft(AcademicTerm::query()->lockForUpdate()->findOrFail($term->id), request()->user()->id);
    }
}
