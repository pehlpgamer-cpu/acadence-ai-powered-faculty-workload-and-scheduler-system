<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\SaveWorkloadPolicyRequest;
use App\Models\AcademicTerm;
use App\Models\FacultyDesignation;
use App\Permissions\V1\Abilities;
use App\Services\AuditLog;
use App\Services\WorkloadPolicies;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class WorkloadPolicyController
{
    /** Policy values compared in the audit trail (old vs new). */
    private const array AUDITED = [
        'teaching_limit', 'research_limit', 'teaching_unit', 'research_unit',
        'credit_conversion_rules', 'teaching_per_scheduled_hour', 'teaching_per_course_unit',
    ];

    public function show(AcademicTerm $academicTerm, FacultyDesignation $facultyDesignation): JsonResponse
    {
        Gate::authorize(Abilities::WORKLOAD_POLICIES_MANAGE);
        abort_if($academicTerm->trashed(), 404);

        return response()->json(['data' => WorkloadPolicies::revisions($academicTerm->id, $facultyDesignation->id)->get()]);
    }

    public function update(SaveWorkloadPolicyRequest $request, AcademicTerm $academicTerm, FacultyDesignation $facultyDesignation): JsonResponse
    {
        $id = DB::transaction(function () use ($request, $academicTerm, $facultyDesignation) {
            $term = AcademicTerm::query()->lockForUpdate()->findOrFail($academicTerm->id);
            if ($term->isArchived()) {
                throw ValidationException::withMessages(['academic_term_id' => 'This academic term is archived.']);
            }

            $designation = FacultyDesignation::query()->lockForUpdate()->findOrFail($facultyDesignation->id);
            $previous = (array) (WorkloadPolicies::revisions($term->id, $designation->id)->first(self::AUDITED) ?? []);

            $id = DB::table('workload_policy_revisions')->insertGetId([
                ...($request->only(['teaching_per_scheduled_hour', 'teaching_per_course_unit']) === []
                    ? (array) WorkloadPolicies::revisions($term->id, $designation->id)
                        ->first(['teaching_per_scheduled_hour', 'teaching_per_course_unit'])
                    : []),
                ...$request->validated(),
                'academic_term_id' => $term->id,
                'faculty_designation_id' => $designation->id,
                'changed_by' => $request->user()->id,
                'created_at' => now(),
            ]);
            AuditLog::record(
                'workload_policy.updated',
                'faculty_designation',
                $designation->id,
                $previous,
                (array) DB::table('workload_policy_revisions')->where('id', $id)->first(self::AUDITED),
                ['revision_id' => $id, 'designation' => $designation->name],
                $term->id,
            );

            return $id;
        }, 2);

        return response()->json(['id' => $id], 201);
    }
}
