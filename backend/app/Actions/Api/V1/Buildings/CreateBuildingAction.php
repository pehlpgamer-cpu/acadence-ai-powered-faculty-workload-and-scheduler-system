<?php declare(strict_types=1);

namespace App\Actions\Api\V1\Buildings;

use App\DTOs\Api\V1\Buildings\CreateUpdateBuildingDto;
use App\Models\Building;

use Illuminate\Support\Facades\DB;

readonly final class CreateBuildingAction
{
    public function __invoke(CreateUpdateBuildingDto $dto): Building
    {
        return DB::transaction(
            callback:
                function () use ($dto)
                {
                    return Building::query()->create([
                        'name' => $dto->name,
                        'floors' => $dto->floors,
                        'rooms' => $dto->rooms,
                        'google_map_link' => $dto->google_map_link,
                    ]);
                },
            attempts: 2
        );
    }
}
