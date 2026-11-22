<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\IndexWorkloadScheduleRequest;
use App\Http\Requests\Api\V1\ReplaceWorkloadScheduleRequest;
use App\Http\Requests\Api\V1\StoreWorkloadScheduleRequest;
use App\Http\Requests\Api\V1\UpdateWorkloadScheduleRequest;
use App\Http\Resources\Api\V1\WorkloadScheduleResource;
use App\Models\WorkloadSchedule;

use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class WorkloadScheduleController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[academic_term_id]', type: 'string', required: true)]
    #[QueryParameter('filter[faculty_id]', type: 'int')]
    #[QueryParameter('filter[workload_type_id]', type: 'string')]
    #[QueryParameter('filter[course_id]', type: 'string')]
    #[QueryParameter('filter[course_offering_id]', type: 'string')]
    #[QueryParameter('filter[room_id]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'faculty_id,-created_at')]
    public function index(IndexWorkloadScheduleRequest $request): JsonResponse
    {
        // IndexWorkloadScheduleRequest checks WorkloadSchedulePolicy::viewAny() and requires a term.
        $response = QueryBuilder::for(WorkloadSchedule::class)
            ->allowedFilters(
                AllowedFilter::exact('academic_term_id'),
                AllowedFilter::exact('faculty_id'),
                AllowedFilter::exact('workload_type_id'),
                AllowedFilter::exact('course_id'),
                AllowedFilter::exact('course_offering_id'),
                AllowedFilter::exact('room_id'),
            )
            ->defaultSort('faculty_id')
            ->allowedSorts('faculty_id', 'workload_type_id', 'course_id', 'room_id', 'day', 'time_start')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWorkloadScheduleRequest $request): JsonResponse
    {
        $workloadSchedule = DB::transaction(
            callback: fn () => WorkloadSchedule::query()->create($request->scheduleAttributes()),
            attempts: 2
        );

        return response()->json(WorkloadScheduleResource::make($workloadSchedule), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(WorkloadSchedule $workloadSchedule): JsonResponse
    {
        Gate::authorize('view', $workloadSchedule);

        return response()->json(WorkloadScheduleResource::make($workloadSchedule));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateWorkloadScheduleRequest $request, WorkloadSchedule $workloadSchedule): JsonResponse
    {
        DB::transaction(
            callback: fn () => $workloadSchedule->update($request->scheduleAttributes()),
            attempts: 2
        );

        return response()->json(WorkloadScheduleResource::make($workloadSchedule->refresh()));
    }

    /**
     * Fully replace the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function replace(ReplaceWorkloadScheduleRequest $request, WorkloadSchedule $workloadSchedule): JsonResponse
    {
        // ReplaceWorkloadScheduleRequest already checks WorkloadSchedulePolicy::replace().
        DB::transaction(
            callback: fn () => $workloadSchedule->update($request->scheduleAttributes()),
            attempts: 2
        );

        return response()->json(WorkloadScheduleResource::make($workloadSchedule->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(WorkloadSchedule $workloadSchedule): JsonResponse
    {
        Gate::authorize('delete', $workloadSchedule);

        $isSuccessful = DB::transaction(
            callback: function () use ($workloadSchedule) {
                return $workloadSchedule->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted workloadschedule $workloadSchedule->id"
            ]);
        }

        return response()->json(
            data: [
                'message' => "workloadschedule $workloadSchedule->id not found"
            ],
            status: 404
        );
    }

    
}
