<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\AssignFacultyDesignationRequest;
use App\Http\Requests\Api\V1\SaveFacultyDesignationRequest;
use App\Models\AcademicTerm;
use App\Models\FacultyDesignation;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Permissions\V1\Abilities;
use App\Services\WorkloadPolicies;
use App\Services\ResearchActivities;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class FacultyDesignationController
{
    public function index(): JsonResponse
    {
        abort_unless(Gate::any([
            Abilities::FACULTY_DESIGNATIONS_INDEX,
            Abilities::FACULTY_DESIGNATIONS_MANAGE,
            Abilities::FACULTY_DESIGNATIONS_ASSIGN,
            Abilities::WORKLOAD_POLICIES_MANAGE,
        ]), 403);

        return response()->json(FacultyDesignation::query()->orderBy('name')->get(['id', 'name']));
    }

    public function store(SaveFacultyDesignationRequest $request): JsonResponse
    {
        return response()->json(FacultyDesignation::query()->create($request->validated()), 201);
    }

    public function update(SaveFacultyDesignationRequest $request, FacultyDesignation $facultyDesignation): JsonResponse
    {
        $facultyDesignation->update($request->validated());

        return response()->json($facultyDesignation);
    }

    public function destroy(FacultyDesignation $facultyDesignation): JsonResponse
    {
        Gate::authorize(Abilities::FACULTY_DESIGNATIONS_MANAGE);
        $facultyDesignation->delete();

        return response()->json(null, 204);
    }

    #[QueryParameter('page', type: 'int')]
    public function faculty(AcademicTerm $academicTerm): JsonResponse
    {
        abort_unless(Gate::any([
            Abilities::FACULTY_DESIGNATIONS_ASSIGN,
            Abilities::RESEARCH_ACTIVITIES_MANAGE,
            Abilities::SCHEDULE_EXPORTS_FACULTY,
        ]), 403);

        return response()->json(User::role(RoleRecords::ROLES['professor']['name'])
            ->leftJoin('faculty_designation_assignments as assignment', function ($join) use ($academicTerm) {
                $join->on('assignment.faculty_id', '=', 'users.id')
                    ->where('assignment.academic_term_id', $academicTerm->id);
            })
            ->orderBy('users.name')->orderBy('users.id')
            ->paginate(20, ['users.id', 'users.name', 'users.email', 'users.public_id',
                'assignment.faculty_designation_id', 'assignment.designation_name',
                ...(request()->user()->can('users.update') ? ['users.first_name', 'users.middle_name', 'users.last_name',
                    'users.major', 'users.birth_date', 'users.gender_id', 'users.workload_hours',
                    'users.overload_priority', 'users.approved_at'] : []),
            ]));
    }

    public function show(AcademicTerm $academicTerm, User $user): JsonResponse
    {
        abort_unless(Gate::allows('view', $user)
            || (Gate::any([Abilities::FACULTY_DESIGNATIONS_ASSIGN, Abilities::RESEARCH_ACTIVITIES_MANAGE])
                && $user->hasRole(RoleRecords::ROLES['professor']['name'])), 403);

        $assignment = DB::table('faculty_designation_assignments')
            ->where('academic_term_id', $academicTerm->id)->where('faculty_id', $user->id)
            ->first(['faculty_designation_id', 'designation_name']);

        $schedules = WorkloadSchedule::query()->forTerm($academicTerm->id)
            ->where('faculty_id', $user->id);
        $policy = WorkloadPolicies::limits($academicTerm->id, $assignment?->faculty_designation_id);
        $canReadWorkload = Gate::allows('viewAny', WorkloadSchedule::class)
            || (request()->user()->is($user) && request()->user()->can(Abilities::WORKLOAD_SCHEDULES_OWNER_SHOW));
        $research = $canReadWorkload || Gate::allows(Abilities::RESEARCH_ACTIVITIES_MANAGE)
            ? ResearchActivities::summary($academicTerm->id, $user->id) : null;

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'designation' => $assignment,
            'workload_policy' => $policy,
            'teaching_assessment' => $canReadWorkload && $policy !== null
                ? WorkloadPolicies::assessTeaching($schedules, $policy) : null,
            'research' => $research,
            'research_assessment' => $research !== null && $policy !== null
                ? WorkloadPolicies::assess($research['credited_workload'], (string) $policy->research_limit)
                : null,
            'workload_policy_status' => $policy ? 'configured' : 'workload policy not configured',
            'scheduled_sessions' => $canReadWorkload ? $schedules->count() : null,
        ]);
    }

    public function assign(AssignFacultyDesignationRequest $request, AcademicTerm $academicTerm, User $user): JsonResponse
    {
        abort_unless($user->hasRole(RoleRecords::ROLES['professor']['name']), 404);

        DB::transaction(function () use ($request, $academicTerm, $user): void {
            $term = AcademicTerm::query()->lockForUpdate()->findOrFail($academicTerm->id);
            if ($term->isArchived()) {
                throw ValidationException::withMessages(['academic_term_id' => 'This academic term is archived.']);
            }

            $designation = FacultyDesignation::query()->lockForUpdate()->findOrFail($request->validated('faculty_designation_id'));
            DB::table('faculty_designation_assignments')->upsert([[
                'faculty_id' => $user->id,
                'academic_term_id' => $term->id,
                'faculty_designation_id' => $designation->id,
                'designation_name' => $designation->name,
            ]], ['faculty_id', 'academic_term_id'], ['faculty_designation_id', 'designation_name']);
        }, 2);

        return response()->json(null, 204);
    }
}
