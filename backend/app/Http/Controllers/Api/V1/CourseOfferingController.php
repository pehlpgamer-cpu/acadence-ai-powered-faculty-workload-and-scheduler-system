<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ResolvesPerPage;
use App\Http\Requests\Api\V1\CourseOffering\IndexCourseOfferingRequest;
use App\Http\Requests\Api\V1\CourseOffering\ReplaceCourseOfferingRequest;
use App\Http\Requests\Api\V1\CourseOffering\StoreCourseOfferingRequest;
use App\Http\Requests\Api\V1\CourseOffering\UpdateCourseOfferingRequest;
use App\Http\Resources\Api\V1\CourseOfferingResource;
use App\Models\Course;
use App\Models\CourseOffering;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class CourseOfferingController
{
    use ResolvesPerPage;

    /**
     * Relations every response needs: course + section label + this offering's own entries.
     */
    private const RELATIONS = [
        'course',
        'collegeSection.program',
        'workloadSchedules:id,course_offering_id,time_start,time_end',
    ];

    /**
     * List offerings of one term, ordered by course code. Each row carries its
     * own required and scheduled weekly minutes.
     */
    #[QueryParameter('filter[academic_term_id]', type: 'string', required: true)]
    #[QueryParameter('filter[course_id]', type: 'string')]
    #[QueryParameter('filter[college_section_id]', type: 'string', description: 'One or comma-separated section IDs')]
    #[QueryParameter('filter[program_id]', type: 'string')]
    #[QueryParameter('filter[college_year]', type: 'string', example: '3', description: 'One year or comma-separated years')]
    #[QueryParameter('filter[search]', type: 'string', example: 'IT 301', description: 'Part of the course code or description')]
    #[QueryParameter('per_page', type: 'int', example: 15, description: 'Rows per page, at most 100')]
    public function index(IndexCourseOfferingRequest $request): JsonResponse
    {
        // IndexCourseOfferingRequest checks CourseOfferingPolicy::viewAny() and requires a term.
        $ordered = CourseOffering::query()
            ->with(self::RELATIONS)
            ->orderBy(Course::query()->select('course_code')->whereColumn('courses.id', 'course_offerings.course_id'))
            ->orderBy('created_at');

        $offerings = QueryBuilder::for($ordered)
            ->allowedFilters(
                AllowedFilter::callback('academic_term_id', fn (Builder $query, mixed $value) => $query->forTerm($value)),
                AllowedFilter::exact('id'),
                AllowedFilter::exact('course_id'),
                AllowedFilter::exact('college_section_id'),
                AllowedFilter::callback('program_id', fn (Builder $query, mixed $value) => $query
                    ->whereHas('collegeSection', fn (Builder $section) => $section->whereIn('program_id', (array) $value))),
                AllowedFilter::callback('college_year', fn (Builder $query, mixed $value) => $query
                    ->whereHas('collegeSection', fn (Builder $section) => $section->whereIn('college_year', (array) $value))),
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    $like = '%'.trim(is_array($value) ? implode(',', $value) : (string) $value).'%';
                    $query->whereHas('course', fn (Builder $course) => $course->where(fn (Builder $inner) => $inner
                        ->whereLike('course_code', $like)
                        ->orWhereLike('course_description', $like)));
                }),
            )
            ->paginate($this->perPage())
            ->appends(request()->query());

        return response()->json($offerings);
    }

    public function store(StoreCourseOfferingRequest $request): JsonResponse
    {
        // StoreCourseOfferingRequest already checks CourseOfferingPolicy::create().
        $offering = DB::transaction(
            callback: fn () => CourseOffering::query()->create($request->validated()),
            attempts: 2
        );

        return response()->json(CourseOfferingResource::make($offering->load(self::RELATIONS)), 201);
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(CourseOffering $courseOffering): JsonResponse
    {
        Gate::authorize('view', $courseOffering);

        return response()->json(CourseOfferingResource::make($courseOffering->load(self::RELATIONS)));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateCourseOfferingRequest $request, CourseOffering $courseOffering): JsonResponse
    {
        // UpdateCourseOfferingRequest already checks CourseOfferingPolicy::update().
        DB::transaction(callback: fn () => $courseOffering->update($request->validated()), attempts: 2);

        return response()->json(CourseOfferingResource::make($courseOffering->refresh()->load(self::RELATIONS)));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceCourseOfferingRequest $request, CourseOffering $courseOffering): JsonResponse
    {
        // ReplaceCourseOfferingRequest already checks CourseOfferingPolicy::replace().
        DB::transaction(callback: fn () => $courseOffering->update($request->validated()), attempts: 2);

        return response()->json(CourseOfferingResource::make($courseOffering->refresh()->load(self::RELATIONS)));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(CourseOffering $courseOffering): JsonResponse
    {
        Gate::authorize('delete', $courseOffering);

        $courseOffering->delete();

        return response()->json(['message' => "successfully deleted course offering {$courseOffering->id}"]);
    }
}
