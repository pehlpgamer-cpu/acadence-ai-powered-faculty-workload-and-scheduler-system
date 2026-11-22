<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ReplaceGenderRequest;
use App\Http\Requests\Api\V1\StoreGenderRequest;
use App\Http\Requests\Api\V1\UpdateGenderRequest;
use App\Http\Resources\Api\V1\GenderResource;
use App\Models\Gender;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;

class GenderController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[gender]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'gender,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Gender::class);

        $response = QueryBuilder::for(Gender::class)
            ->allowedFilters(
                'gender'
            )
            ->defaultSort('gender')
            ->allowedSorts('gender')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGenderRequest $request): JsonResponse
    {
        $gender = DB::transaction(
            callback: function () use ($request) {
                return Gender::query()->create($request->validated());
            },
            attempts: 2
        );

        return response()->json(GenderResource::make($gender), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(Gender $gender): JsonResponse
    {
        Gate::authorize('view', $gender);

        return response()->json(GenderResource::make($gender));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateGenderRequest $request, Gender $gender): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $gender) {
                $gender->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(GenderResource::make($gender->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceGenderRequest $request, Gender $gender): JsonResponse
    {
        // ReplaceGenderRequest already checks GenderPolicy::replace().
        DB::transaction(
            callback: fn () => $gender->update($request->validated()),
            attempts: 2
        );

        return response()->json(GenderResource::make($gender->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(Gender $gender): JsonResponse
    {
        Gate::authorize('delete', $gender);

        $isSuccessful = DB::transaction(
            callback: function () use ($gender) {
                return $gender->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted gender $gender->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "gender $gender->id not found"
            ],
            status: 404
        );
    }
}

