<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\AcademicTerm\ArchiveAcademicTermRequest;
use App\Http\Requests\Api\V1\AcademicTerm\ReopenAcademicTermRequest;
use App\Http\Requests\Api\V1\AcademicTerm\ReplaceAcademicTermRequest;
use App\Http\Requests\Api\V1\AcademicTerm\StoreAcademicTermRequest;
use App\Http\Requests\Api\V1\AcademicTerm\UpdateAcademicTermRequest;
use App\Http\Resources\Api\V1\AcademicTermResource;
use App\Models\AcademicTerm;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class AcademicTermController
{
    /**
     * List academic terms, newest first.
     */
    #[QueryParameter('filter[status]', type: 'string', example: 'active')]
    #[QueryParameter('filter[academic_year]', type: 'string', example: '2026-2027')]
    #[QueryParameter('filter[semester]', type: 'int', example: 1)]
    #[QueryParameter('sort', type: 'string', example: '-start_date')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', AcademicTerm::class);

        $terms = QueryBuilder::for(AcademicTerm::class)
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('academic_year'),
                AllowedFilter::exact('semester'),
            )
            ->defaultSort('-start_date')
            ->allowedSorts('start_date', 'end_date', 'academic_year', 'semester')
            ->paginate()
            ->appends(request()->query());

        return response()->json($terms);
    }

    public function store(StoreAcademicTermRequest $request): JsonResponse
    {
        // StoreAcademicTermRequest already checks AcademicTermPolicy::create().
        $term = DB::transaction(
            callback: fn () => AcademicTerm::query()->create($request->validated()),
            attempts: 2
        );

        return response()->json(AcademicTermResource::make($term->refresh()), 201);
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(AcademicTerm $academicTerm): JsonResponse
    {
        Gate::authorize('view', $academicTerm);

        return response()->json(AcademicTermResource::make($academicTerm));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateAcademicTermRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        // UpdateAcademicTermRequest already checks AcademicTermPolicy::update().
        DB::transaction(callback: fn () => $academicTerm->update($request->validated()), attempts: 2);

        return response()->json(AcademicTermResource::make($academicTerm->refresh()));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceAcademicTermRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        // ReplaceAcademicTermRequest already checks AcademicTermPolicy::replace().
        DB::transaction(callback: fn () => $academicTerm->update($request->validated()), attempts: 2);

        return response()->json(AcademicTermResource::make($academicTerm->refresh()));
    }

    /**
     * Archive a term. Archived terms and their schedules become read-only.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function archive(ArchiveAcademicTermRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        $academicTerm->archive();

        return response()->json(AcademicTermResource::make($academicTerm->refresh()));
    }

    /**
     * Reopen an archived term so it can be corrected.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function reopen(ReopenAcademicTermRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        $academicTerm->reopen();

        return response()->json(AcademicTermResource::make($academicTerm->refresh()));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(AcademicTerm $academicTerm): JsonResponse
    {
        Gate::authorize('delete', $academicTerm);

        $academicTerm->delete();

        return response()->json(['message' => "successfully deleted academic term {$academicTerm->id}"]);
    }
}
