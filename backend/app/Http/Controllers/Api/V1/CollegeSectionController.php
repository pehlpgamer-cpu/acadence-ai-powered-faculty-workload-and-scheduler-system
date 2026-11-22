<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ReplaceCollegeSectionRequest;
use App\Http\Requests\Api\V1\StoreCollegeSectionRequest;
use App\Http\Requests\Api\V1\UpdateCollegeSectionRequest;
use App\Http\Resources\Api\V1\CollegeSectionResource;
use App\Models\CollegeSection;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;

class CollegeSectionController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[student_quantity]', type: 'int')]
    #[QueryParameter('filter[section_number]', type: 'int')]
    #[QueryParameter('filter[college_year]', type: 'int')]
    #[QueryParameter('sort', type: 'string', example: 'college_year,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', CollegeSection::class);

        $response = QueryBuilder::for(CollegeSection::class)
            ->allowedFilters(
                AllowedFilter::operator('student_quantity', FilterOperator::DYNAMIC),
                AllowedFilter::operator('section_number', FilterOperator::DYNAMIC),
                AllowedFilter::operator('college_year', FilterOperator::DYNAMIC)
            )
            ->defaultSort('college_year')
            ->allowedSorts('student_quantity', 'section_number', 'college_year')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCollegeSectionRequest $request): JsonResponse
    {
        $collegeSection = DB::transaction(
            callback: function () use ($request) {
                return CollegeSection::query()->create($request->validated());
            },
            attempts: 2
        );

        return response()->json(CollegeSectionResource::make($collegeSection), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(CollegeSection $collegeSection): JsonResponse
    {
        Gate::authorize('view', $collegeSection);

        return response()->json(CollegeSectionResource::make($collegeSection));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateCollegeSectionRequest $request, CollegeSection $collegeSection): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $collegeSection) {
                $collegeSection->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(CollegeSectionResource::make($collegeSection->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceCollegeSectionRequest $request, CollegeSection $collegeSection): JsonResponse
    {
        // ReplaceCollegeSectionRequest already checks CollegeSectionPolicy::replace().
        DB::transaction(
            callback: fn () => $collegeSection->update($request->validated()),
            attempts: 2
        );

        return response()->json(CollegeSectionResource::make($collegeSection->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(CollegeSection $collegeSection): JsonResponse
    {
        Gate::authorize('delete', $collegeSection);

        $isSuccessful = DB::transaction(
            callback: function () use ($collegeSection) {
                return $collegeSection->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted collegesection $collegeSection->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "collegesection $collegeSection->id not found"
            ],
            status: 404
        );
    }
}
