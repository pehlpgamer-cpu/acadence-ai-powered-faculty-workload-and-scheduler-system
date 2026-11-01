<?php declare(strict_types=1);

namespace App\Actions\Api\V1\Buildings;

use App\Http\Resources\Api\V1\BuildingResource;
use App\Models\Building;

readonly final class GetBuildingAction
{
    /**
     * @return 
    */
    public function __invoke(Building $building) : BuildingResource
    {
        return BuildingResource::make($building);
    }
}