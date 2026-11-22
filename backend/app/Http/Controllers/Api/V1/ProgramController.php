<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ResolvesPerPage;
use App\Http\Requests\Api\V1\Program\ReplaceProgramRequest;
use App\Http\Requests\Api\V1\Program\StoreProgramRequest;
use App\Http\Requests\Api\V1\Program\UpdateProgramRequest;
use App\Http\Resources\Api\V1\ProgramResource;
use App\Models\Program;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class ProgramController
{
    use ResolvesPerPage;

    #[QueryParameter('filter[code]', type: 'string', example: 'BSIT')]
    #[QueryParameter('filter[name]', type: 'string')]
    #[QueryParameter('per_page', type: 'int', example: 15, description: 'Rows per page, at most 100')]
    #[QueryParameter('sort', type: 'string', example: 'code')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Program::class);

        $programs = QueryBuilder::for(Program::class)
            ->allowedFilters(AllowedFilter::exact('code'), 'name')
            ->defaultSort('code')
            ->allowedSorts('code', 'name')
            ->paginate($this->perPage())
            ->appends(request()->query());

        return response()->json($programs);
    }

    public function store(StoreProgramRequest $request): JsonResponse
    {
        // StoreProgramRequest already checks ProgramPolicy::create().
        $program = DB::transaction(fn () => Program::query()->create($request->validated()), attempts: 2);

        return response()->json(ProgramResource::make($program), 201);
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(Program $program): JsonResponse
    {
        Gate::authorize('view', $program);

        return response()->json(ProgramResource::make($program));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateProgramRequest $request, Program $program): JsonResponse
    {
        // UpdateProgramRequest already checks ProgramPolicy::update().
        DB::transaction(fn () => $program->update($request->validated()), attempts: 2);

        return response()->json(ProgramResource::make($program->refresh()));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceProgramRequest $request, Program $program): JsonResponse
    {
        // ReplaceProgramRequest already checks ProgramPolicy::replace().
        DB::transaction(fn () => $program->update($request->validated()), attempts: 2);

        return response()->json(ProgramResource::make($program->refresh()));
    }

    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(Program $program): JsonResponse
    {
        Gate::authorize('delete', $program);

        $program->delete();

        return response()->json(['message' => "successfully deleted program {$program->id}"]);
    }
}
