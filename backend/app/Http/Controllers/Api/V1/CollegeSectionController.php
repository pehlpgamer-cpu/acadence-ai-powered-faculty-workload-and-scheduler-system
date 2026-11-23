<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ResolvesPerPage;
use App\Http\Requests\Api\V1\IndexCollegeSectionRequest;
use App\Http\Requests\Api\V1\ReplaceCollegeSectionRequest;
use App\Http\Requests\Api\V1\StoreCollegeSectionRequest;
use App\Http\Requests\Api\V1\UpdateCollegeSectionRequest;
use App\Http\Resources\Api\V1\CollegeSectionResource;
use App\Models\CollegeSection;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class CollegeSectionController
{
    use ResolvesPerPage;

    /**
     * List sections of one term. Select one or several with filter[id]=a,b,
     * or every section of a year with filter[college_year]=3.
     */
    #[QueryParameter('filter[academic_term_id]', type: 'string', required: true)]
    #[QueryParameter('filter[id]', type: 'string', description: 'Comma-separated section IDs')]
    #[QueryParameter('filter[program_id]', type: 'string')]
    #[QueryParameter('filter[college_year]', type: 'string', example: '3', description: 'One year or comma-separated years')]
    #[QueryParameter('filter[section_number]', type: 'int')]
    #[QueryParameter('filter[section_code]', type: 'string', example: 'F3')]
    #[QueryParameter('filter[search]', type: 'string', example: 'BSIT 3-F3', description: 'A full label, or part of a program or section code')]
    #[QueryParameter('per_page', type: 'int', example: 15, description: 'Rows per page, at most 100')]
    #[QueryParameter('sort', type: 'string', example: 'college_year,section_code')]
    public function index(IndexCollegeSectionRequest $request): JsonResponse
    {
        // IndexCollegeSectionRequest checks CollegeSectionPolicy::viewAny() and requires a term.
        $response = QueryBuilder::for(CollegeSection::class)
            ->with(['program', 'curriculumVersion:id,name,version,status'])
            ->allowedFilters(
                AllowedFilter::exact('academic_term_id'),
                AllowedFilter::exact('id'),
                AllowedFilter::exact('program_id'),
                AllowedFilter::exact('college_year'),
                AllowedFilter::exact('section_number'),
                AllowedFilter::exact('section_code'),
                AllowedFilter::callback('search', $this->search(...)),
            )
            ->defaultSort('college_year', 'section_number')
            ->allowedSorts('college_year', 'section_number', 'section_code', 'student_quantity')
            ->paginate($this->perPage())
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCollegeSectionRequest $request): JsonResponse
    {
        $collegeSection = DB::transaction(
            callback: function () use ($request) {
                return CollegeSection::query()->create($request->validated());
            },
            attempts: 2
        );

        return response()->json(CollegeSectionResource::make($collegeSection->load(['program', 'curriculumVersion:id,name,version,status'])), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(CollegeSection $collegeSection): JsonResponse
    {
        Gate::authorize('view', $collegeSection);

        return response()->json(CollegeSectionResource::make($collegeSection->load(['program', 'curriculumVersion:id,name,version,status'])));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateCollegeSectionRequest $request, CollegeSection $collegeSection): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $collegeSection) {
                $collegeSection->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(CollegeSectionResource::make($collegeSection->refresh()->load(['program', 'curriculumVersion:id,name,version,status'])));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceCollegeSectionRequest $request, CollegeSection $collegeSection): JsonResponse
    {
        // ReplaceCollegeSectionRequest already checks CollegeSectionPolicy::replace().
        DB::transaction(
            callback: fn () => $collegeSection->update($request->validated()),
            attempts: 2
        );

        return response()->json(CollegeSectionResource::make($collegeSection->refresh()->load(['program', 'curriculumVersion:id,name,version,status'])));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(CollegeSection $collegeSection): JsonResponse
    {
        Gate::authorize('delete', $collegeSection);

        $isSuccessful = DB::transaction(
            callback: function () use ($collegeSection) {
                return $collegeSection->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted collegesection $collegeSection->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "collegesection $collegeSection->id not found"
            ],
            status: 404
        );
    }

    /**
     * "BSIT 3-F3" matches that exact section; anything else is a partial
     * match on the program code or section code.
     */
    private function search(Builder $query, mixed $value): void
    {
        // Spatie splits filter values on commas; rejoin them into one search string.
        $text = strtoupper(trim(is_array($value) ? implode(',', $value) : (string) $value));

        if (preg_match('/^([A-Z0-9]+)\s+([1-4])-([A-Z0-9]+)$/', $text, $label) === 1) {
            $query->where('college_year', (int) $label[2])
                ->where('section_code', $label[3])
                ->whereHas('program', fn (Builder $program) => $program->where('code', $label[1]));

            return;
        }

        $like = '%'.$text.'%';
        $query->where(fn (Builder $inner) => $inner
            ->where('section_code', 'like', $like)
            ->orWhereHas('program', fn (Builder $program) => $program->where('code', 'like', $like)));
    }
}
