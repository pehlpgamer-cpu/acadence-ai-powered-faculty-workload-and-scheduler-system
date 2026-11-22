<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ReplaceWorkloadTypeRequest;
use App\Http\Requests\Api\V1\StoreWorkloadTypeRequest;
use App\Http\Requests\Api\V1\UpdateWorkloadTypeRequest;
use App\Http\Resources\Api\V1\WorkloadTypeResource;
use App\Models\WorkloadType;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\QueryBuilder;

class WorkloadTypeController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[type]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'type,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', WorkloadType::class);

        $response = QueryBuilder::for(WorkloadType::class)
            ->allowedFilters(
                'type'
            )
            ->defaultSort('type')
            ->allowedSorts('type')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWorkloadTypeRequest $request): JsonResponse
    {
        $workloadType = DB::transaction(
            callback: function () use ($request) {
                return WorkloadType::query()->create($request->validated());
            },
            attempts: 2
        );

        return response()->json(WorkloadTypeResource::make($workloadType), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(WorkloadType $workloadType): JsonResponse
    {
        Gate::authorize('view', $workloadType);

        return response()->json(WorkloadTypeResource::make($workloadType));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateWorkloadTypeRequest $request, WorkloadType $workloadType): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $workloadType) {
                $workloadType->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(WorkloadTypeResource::make($workloadType->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceWorkloadTypeRequest $request, WorkloadType $workloadType): JsonResponse
    {
        // ReplaceWorkloadTypeRequest already checks WorkloadTypePolicy::replace().
        DB::transaction(
            callback: fn () => $workloadType->update($request->validated()),
            attempts: 2
        );

        return response()->json(WorkloadTypeResource::make($workloadType->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(WorkloadType $workloadType): JsonResponse
    {
        Gate::authorize('delete', $workloadType);

        $isSuccessful = DB::transaction(
            callback: function () use ($workloadType) {
                return $workloadType->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted workloadtype $workloadType->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "workloadtype $workloadType->id not found"
            ],
            status: 404
        );
    }
}
