<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Dedoc\Scramble\Attributes\QueryParameter;
use App\Http\Requests\Api\V1\StoreCourseRoomRequest;
use App\Http\Requests\Api\V1\UpdateCourseRoomRequest;
use App\Models\Course;
use App\Models\CourseRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CourseRoomController
{
    #[QueryParameter('page', type: 'int')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', CourseRoom::class);

        return response()->json(CourseRoom::query()->orderBy('id')->paginate(25));
    }

    public function store(StoreCourseRoomRequest $request): JsonResponse
    {
        $input = $request->validated();

        $entry = DB::transaction(function () use ($input) {
            Course::query()->lockForUpdate()->findOrFail($input['course_id']);
            $entry = CourseRoom::withTrashed()->firstOrNew([
                'course_id' => $input['course_id'],
                'room_id' => $input['room_id'],
            ]);
            $entry->fill($input);
            $entry->deleted_at = null;
            $entry->save();

            return $entry;
        }, 2);

        return response()->json($entry, 201);
    }

    public function destroy(CourseRoom $entry): JsonResponse
    {
        Gate::authorize('delete', $entry);
        $entry->delete();

        return response()->json(null, 204);
    }

    public function update(UpdateCourseRoomRequest $request, CourseRoom $entry): JsonResponse
    {
        $entry->update($request->validated());

        return response()->json($entry);
    }
}
