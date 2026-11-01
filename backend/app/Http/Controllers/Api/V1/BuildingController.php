<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Api\V1\Buildings\CreateBuildingAction;
use App\Actions\Api\V1\Buildings\GetBuildingAction;
use App\Actions\Api\V1\Buildings\QueryBuildingsAction;
use App\Http\Requests\StoreBuildingRequest;
use App\Http\Requests\UpdateBuildingRequest;
use App\Http\Resources\Api\V1\BuildingResource;
use App\Models\Building;
use Illuminate\Pagination\LengthAwarePaginator;

class BuildingController
{
    /**
     * Display a listing of the resource.
     */
    public function index(QueryBuildingsAction $action): LengthAwarePaginator
    {
        return $action();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBuildingRequest $request, CreateBuildingAction $action)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Building $building, GetBuildingAction $action)
    {
        return $action($building);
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
