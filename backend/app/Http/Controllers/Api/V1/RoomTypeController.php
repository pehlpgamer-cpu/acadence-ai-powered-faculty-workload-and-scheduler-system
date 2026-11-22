<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ReplaceRoomTypeRequest;
use App\Http\Requests\Api\V1\StoreRoomTypeRequest;
use App\Http\Requests\Api\V1\UpdateRoomTypeRequest;
use App\Http\Resources\Api\V1\RoomTypeResource;
use App\Models\RoomType;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;

class RoomTypeController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[type]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'type,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', RoomType::class);

        $response = QueryBuilder::for(RoomType::class)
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
    public function store(StoreRoomTypeRequest $request): JsonResponse
    {
        $roomType = DB::transaction(
            callback: function () use ($request) {
                return RoomType::query()->create($request->validated());
            },
            attempts: 2
        );

        return response()->json(RoomTypeResource::make($roomType), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(RoomType $roomType): JsonResponse
    {
        Gate::authorize('view', $roomType);

        return response()->json(RoomTypeResource::make($roomType));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateRoomTypeRequest $request, RoomType $roomType): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $roomType) {
                $roomType->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(RoomTypeResource::make($roomType->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceRoomTypeRequest $request, RoomType $roomType): JsonResponse
    {
        // ReplaceRoomTypeRequest already checks RoomTypePolicy::replace().
        DB::transaction(
            callback: fn () => $roomType->update($request->validated()),
            attempts: 2
        );

        return response()->json(RoomTypeResource::make($roomType->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(RoomType $roomType): JsonResponse
    {
        Gate::authorize('delete', $roomType);

        $isSuccessful = DB::transaction(
            callback: function () use ($roomType) {
                return $roomType->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted roomtype $roomType->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "roomtype $roomType->id not found"
            ],
            status: 404
        );
    }
}
