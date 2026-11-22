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

            $blocks = collect($request->validated('blocks'))->unique(
                fn ($block) => implode('|', [$block['day'], $block['time_start'], $block['time_end']]),
            );
            if ($blocks->count() !== count($request->validated('blocks'))) {
                throw ValidationException::withMessages(['blocks' => 'Each research block must be unique.']);
            }

            foreach ($blocks as $index => $block) {
                $block['time_start'] .= ':00';
                $block['time_end'] .= ':00';
                try {
                    ScheduleValidation::validate(new WorkloadSchedule([
                        ...$block,
                        'academic_term_id' => $term->id,
                        'faculty_id' => $user->id,
                        'is_on_site' => false,
                    ]));
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['blocks.'.$index => $exception->getMessage()]);
                }
                DB::table('research_blocks')->insert([...$block, 'research_activity_id' => $id]);
            }

            return $id;
        }, 2);
    }

    private function lockTerm(AcademicTerm $term): void
    {
        if (AcademicTerm::query()->lockForUpdate()->findOrFail($term->id)->isArchived()) {
            throw ValidationException::withMessages(['academic_term_id' => 'This academic term is archived.']);
        }
    }
}
