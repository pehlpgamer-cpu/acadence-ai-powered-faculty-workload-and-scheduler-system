<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ResolvesPerPage;
use App\Http\Requests\Api\V1\ReplaceCourseRequest;
use App\Http\Requests\Api\V1\StoreCourseRequest;
use App\Http\Requests\Api\V1\UpdateCourseRequest;
use App\Http\Resources\Api\V1\CourseResource;
use App\Models\Course;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class CourseController
{
    use ResolvesPerPage;

    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[search]', type: 'string', example: 'IT 301', description: 'Part of the course code or description')]
    #[QueryParameter('filter[course_code]', type: 'string')]
    #[QueryParameter('filter[semester]', type: 'int')]
    #[QueryParameter('filter[college_year]', type: 'int')]
    #[QueryParameter('per_page', type: 'int', example: 15, description: 'Rows per page, at most 100')]
    #[QueryParameter('sort', type: 'string', example: 'course_code,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Course::class);

        $response = QueryBuilder::for(Course::class)
            ->allowedFilters(
                AllowedFilter::partial('course_code'),
                AllowedFilter::callback('semester', fn (Builder $query, mixed $value) => $query->whereIn('courses.id',
                    DB::table('curriculum_placements')->whereIn('semester', (array) $value)->select('course_id'))),
                AllowedFilter::callback('college_year', fn (Builder $query, mixed $value) => $query->whereIn('courses.id',
                    DB::table('curriculum_placements')->whereIn('college_year', (array) $value)->select('course_id'))),
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    // Spatie splits filter values on commas; rejoin them. whereLike ignores case on every driver.
                    $like = '%'.trim(is_array($value) ? implode(',', $value) : (string) $value).'%';
                    $query->where(fn (Builder $inner) => $inner
                        ->whereLike('course_code', $like)
                        ->orWhereLike('course_description', $like));
                }),
            )
            ->defaultSort('course_code')
            ->allowedSorts('course_code', 'course_description', 'lecture_minutes', 'laboratory_minutes', 'total_minutes', 'units')
            ->paginate($this->perPage())
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourseRequest $request): JsonResponse
    {
        $course = DB::transaction(
            callback: function () use ($request) {
                return Course::query()->create($request->safe()->except(['semester', 'college_year']));
            },
            attempts: 2
        );

        return response()->json(CourseResource::make($course), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(Course $course): JsonResponse
    {
        Gate::authorize('view', $course);

        return response()->json(CourseResource::make($course));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateCourseRequest $request, Course $course): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $course) {
                $course->update($request->safe()->except(['semester', 'college_year']));
            },
            attempts: 2
        );

        return response()->json(CourseResource::make($course->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceCourseRequest $request, Course $course): JsonResponse
    {
        // ReplaceCourseRequest already checks CoursePolicy::replace().
        DB::transaction(
            callback: fn () => $course->update($request->safe()->except(['semester', 'college_year'])),
            attempts: 2
        );

        return response()->json(CourseResource::make($course->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(Course $course): JsonResponse
    {
        Gate::authorize('delete', $course);

        $isSuccessful = DB::transaction(
            callback: function () use ($course) {
                return $course->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted course $course->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "course $course->id not found"
            ],
            status: 404
        );
    }
}
