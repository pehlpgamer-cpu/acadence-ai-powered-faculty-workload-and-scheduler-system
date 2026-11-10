<?php

namespace App\Http\Controllers\Api\V1;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\StoreBuildingRequest;
use App\Http\Requests\Api\V1\UpdateBuildingRequest;
use App\Http\Resources\Api\V1\BuildingResource;
use App\Models\Building;
use App\Models\User;
use App\Permissions\V1\Abilities;
use App\Traits\ApiResponses;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;

class BuildingController extends APIController
{
    use ApiResponses;
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter( 'filter[name]',   type: 'string', example: 'IT Building')]
    #[QueryParameter( 'filter[rooms]',  type: 'int',)]
    #[QueryParameter( 'filter[floors]', type: 'int',)]
    #[QueryParameter( 'filter[trashed]', type: 'string')]
    #[QueryParameter( 'sort', type: 'string', example: 'name,-rooms,floors')]
    public function index(User $user): JsonResponse
    {
        dd((string) $user->role_id);
        if ($user->tokenCan(Abilities::IndexBuilding))
        {
            $response = QueryBuilder::for(Building::class)
                ->allowedFilters('name', 
                    AllowedFilter::operator('rooms', FilterOperator::DYNAMIC),
                    AllowedFilter::operator('floors', FilterOperator::DYNAMIC),
                    AllowedFilter::trashed()
                )
                ->defaultSort('name')
                ->allowedSorts('name', 'floors', 'rooms')
                ->paginate()
                ->appends(request()->query());
    
            return response()->json($response);
        }
        return $this->notAuthorized("not authorized to read records");
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBuildingRequest $request, User $user): JsonResponse
    {
        if ($user->tokenCan(Abilities::CreateBuilding))
        {
            $building = DB::transaction(
                callback:
                    function () use ($request)
                    {
                        return Building::query()->create([
                            'name' => $request->name,
                            'floors' => $request->floors,
                            'rooms' => $request->rooms,
                            'google_map_link' => $request->google_map_link,
                        ]);
                    },
                attempts: 2
            );
            return response()->json(BuildingResource::make($building), 201);
        }
        return $this->notAuthorized("not authorized to create a building");
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(name: '', type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')] // TODO: apply to all controllers
    public function show(Building $building): JsonResponse
    {
        return response()->json(BuildingResource::make($building));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(name: '', type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')] // TODO: apply to all controllers
    public function update(UpdateBuildingRequest $request, Building $building): JsonResponse
    {
        
        DB::transaction(
            callback: function () use ($request, $building)
            {
                if ($request->filled('name'))
                    $building->update(['name' => $request->name]);

                if ($request->filled('floors'))
                    $building->update(['floors' => $request->floors]);

                if ($request->rooms !== null)
                    $building->update(['rooms' => $request->rooms]);

                if ($request->google_map_link !== null)
                    $building->update(['google_map_link' => $request->google_map_link]);
            },
            attempts: 2
        );
        return response()->json(BuildingResource::make($building));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Building $building): JsonResponse
    {

        $isSuccessful = DB::transaction(
            callback: function() use ($building)
            {
                return $building->delete();
            },
            attempts: 2
        );
        if ($isSuccessful)
        {
            return response()->json([
                'message' => "successfully deleted $building building"
            ]);
        }
        else
        {
            return response()->json(
                data: [
                    'message' => "building $building not found"
                ],
                status: 404
            );

        }
    }


}
