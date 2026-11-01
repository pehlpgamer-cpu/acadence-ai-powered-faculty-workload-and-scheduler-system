<?php declare(strict_types=1);

namespace App\Actions\Api\V1\Buildings;

use App\Models\Building;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\Enums\FilterOperator;
use Spatie\QueryBuilder\QueryBuilder;

readonly final class QueryBuildingsAction
{
    /**
     * @return LengthAwarePaginator 
    */
    public function __invoke() : LengthAwarePaginator
    {
        return QueryBuilder::for(Building::class)
            ->allowedFilters('name', 
                AllowedFilter::operator('rooms', FilterOperator::DYNAMIC),
                AllowedFilter::operator('floors', FilterOperator::DYNAMIC),
                AllowedFilter::trashed()
            )
            ->defaultSort('name')
            ->allowedSorts('name', 'floors', 'rooms')
            ->paginate();
    }
}