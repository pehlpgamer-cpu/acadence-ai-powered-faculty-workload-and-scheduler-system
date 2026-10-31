<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\StoreBuildingRequest;
use App\Http\Requests\UpdateBuildingRequest;
use App\Http\Resources\V1\BuildingResource;
use App\Models\Building;
use Illuminate\Http\JsonResponse;
use Laravel\Mcp\Request;

class BuildingController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return BuildingResource::collection(Building::paginate());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBuildingRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Building $building)
    {
        return new BuildingResource($building);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBuildingRequest $request, Building $building)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Building $building)
    {
        //
    }
}
