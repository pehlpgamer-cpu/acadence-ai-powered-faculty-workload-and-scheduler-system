<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Dedoc\Scramble\Attributes\QueryParameter;
use App\Http\Requests\Api\V1\StoreFacultyCourseRequest;
use App\Models\Course;
use App\Models\FacultyCourse;
use App\Models\User;
use App\Const\RoleRecords;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class FacultyCourseController
{
    #[QueryParameter('page', type: 'int')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', FacultyCourse::class);

        return response()->json(FacultyCourse::query()->orderBy('id')->paginate(25));
    }

    public function store(StoreFacultyCourseRequest $request): JsonResponse
    {
        $input = $request->validated();
        if (! User::role(RoleRecords::ROLES['professor']['name'])->whereKey($input['faculty_id'])->exists()) {
            throw ValidationException::withMessages(['faculty_id' => 'Select a faculty member.']);
        }

        $entry = DB::transaction(function () use ($input) {
            Course::query()->lockForUpdate()->findOrFail($input['course_id']);
            $entry = FacultyCourse::withTrashed()->firstOrNew([
                'course_id' => $input['course_id'],
                'faculty_id' => $input['faculty_id'],
            ]);
            $entry->fill($input);
            $entry->deleted_at = null;
            $entry->save();

            return $entry;
        }, 2);

        return response()->json($entry, 201);
    }

    public function destroy(FacultyCourse $entry): JsonResponse
    {
        Gate::authorize('delete', $entry);
        $entry->delete();

        return response()->json(null, 204);
    }
}
