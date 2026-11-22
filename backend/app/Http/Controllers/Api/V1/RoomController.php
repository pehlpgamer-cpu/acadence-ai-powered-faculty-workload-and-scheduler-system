<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ReplaceRoomRequest;
use App\Http\Requests\Api\V1\StoreRoomRequest;
use App\Http\Requests\Api\V1\UpdateRoomRequest;
use App\Http\Resources\Api\V1\RoomResource;
use App\Models\Room;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;

class RoomController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[name]', type: 'string')]
    #[QueryParameter('filter[room_type_id]', type: 'string')]
    #[QueryParameter('filter[building_id]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'name,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Room::class);

        $response = QueryBuilder::for(Room::class)
            ->allowedFilters(
                'name',
                AllowedFilter::exact('room_type_id'),
                AllowedFilter::exact('building_id')
            )
            ->defaultSort('name')
            ->allowedSorts('name', 'room_type_id', 'building_id')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = DB::transaction(
            callback: function () use ($request) {
                return Room::query()->create($request->validated());
            },
            attempts: 2
        );

        return response()->json(RoomResource::make($room), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(Room $room): JsonResponse
    {
        Gate::authorize('view', $room);

        return response()->json(RoomResource::make($room));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $room) {
                $room->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(RoomResource::make($room->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceRoomRequest $request, Room $room): JsonResponse
    {
        // ReplaceRoomRequest already checks RoomPolicy::replace().
        DB::transaction(
            callback: fn () => $room->update($request->validated()),
            attempts: 2
        );

        return response()->json(RoomResource::make($room->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(Room $room): JsonResponse
    {
        Gate::authorize('delete', $room);

        $isSuccessful = DB::transaction(
            callback: function () use ($room) {
                return $room->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted room $room->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "room $room->id not found"
            ],
            status: 404
        );
    }
}
