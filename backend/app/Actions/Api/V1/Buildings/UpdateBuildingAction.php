<?php

declare(strict_types=1);

namespace App\Actions\Api\V1\Buildings;

use App\DTOs\Api\V1\Buildings\CreateUpdateBuildingDto;
use App\Models\Building;
use Illuminate\Support\Facades\DB;

final readonly class UpdateBuildingAction
{


    public function __invoke(CreateUpdateBuildingDto $dto, Building $building): void
    {
        DB::transaction(
            callback: function () use ($dto, $building)
            {
                if ($dto->name !== null)
                    $building->update(['name' => $dto->name,]);

                if ($dto->floors !== null)
                    $building->update(['floors' => $dto->floors,]);

                if ($dto->rooms !== null)
                    $building->update(['rooms' => $dto->rooms,]);

                if ($dto->google_map_link !== null)
                    $building->update(['google_map_link' => $dto->google_map_link,]);
            },
            attempts: 2
        );
    }
}
