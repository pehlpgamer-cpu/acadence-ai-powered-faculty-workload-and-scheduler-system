<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\IndexWorkloadScheduleRequest;
use App\Http\Requests\Api\V1\ReplaceWorkloadScheduleRequest;
use App\Http\Requests\Api\V1\StoreWorkloadScheduleRequest;
use App\Http\Requests\Api\V1\UpdateWorkloadScheduleRequest;
use App\Http\Resources\Api\V1\WorkloadScheduleResource;
use App\Models\WorkloadSchedule;
use App\Models\AcademicTerm;
use App\Services\ScheduleValidation;
use App\Services\ScheduleVersions;
use App\Services\WorkloadPolicies;
use App\Services\ResearchActivities;
use Illuminate\Validation\ValidationException;

use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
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
        // IndexWorkloadScheduleRequest checks viewAny()/viewOwn() and requires a term.
        $response = QueryBuilder::for(WorkloadSchedule::query()->when(
            $request->ownEntriesOnly(),
            fn ($query) => $query->where('faculty_id', $request->user()->getKey()),
        ))
            ->with(['faculty:id,name', 'room:id,name', 'courseOffering.collegeSection.program', 'course:id,course_code'])
            ->allowedFilters(
                AllowedFilter::callback('academic_term_id', fn ($query, $value) => $query->forTerm($value)),
                AllowedFilter::exact('faculty_id'),
                AllowedFilter::exact('workload_type_id'),
                AllowedFilter::callback('course_id', fn ($query, $value) => $query->forCourse($value)),
                AllowedFilter::exact('course_offering_id'),
                AllowedFilter::exact('room_id'),
            )
            ->defaultSort('faculty_id')
            ->allowedSorts('faculty_id', 'workload_type_id', 'room_id', 'day', 'time_start',
                AllowedSort::callback('course_id', fn ($query, bool $descending) => $query->orderByRaw(
                    'coalesce(legacy_course_id, (select course_id from course_offerings where id = workload_schedules.course_offering_id)) '.($descending ? 'desc' : 'asc'),
                )))
            ->paginate()
            ->through(function (WorkloadSchedule $entry): WorkloadSchedule {
                $entry->courseOffering?->setAppends(['academic_term_id']);

                return $entry;
            })
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWorkloadScheduleRequest $request): JsonResponse
    {
        $workloadSchedule = DB::transaction(
            callback: fn () => $this->saveEntry(new WorkloadSchedule(), $request->scheduleAttributes()),
            attempts: 2
        );

        return response()->json(WorkloadScheduleResource::make($workloadSchedule), 201);
    }

    public function preview(StoreWorkloadScheduleRequest $request): JsonResponse
    {
        return $this->previewEntry(new WorkloadSchedule($request->scheduleAttributes()));
    }

    public function previewUpdate(UpdateWorkloadScheduleRequest $request, WorkloadSchedule $workloadSchedule): JsonResponse
    {
        return $this->previewEntry($workloadSchedule->fill($request->scheduleAttributes()));
    }

    private function previewEntry(WorkloadSchedule $entry): JsonResponse
    {
        ScheduleValidation::validate($entry);
        $designation = DB::table('faculty_designation_assignments')
            ->where('academic_term_id', $entry->academic_term_id)
            ->where('faculty_id', $entry->faculty_id)->first(['faculty_designation_id', 'designation_name']);
        $policy = WorkloadPolicies::limits($entry->academic_term_id, $designation?->faculty_designation_id);
        $schedules = WorkloadSchedule::query()->forTerm($entry->academic_term_id)
            ->where('faculty_id', $entry->faculty_id);

        $teaching = $policy === null ? null : WorkloadPolicies::assessTeaching($schedules, $policy, $entry);
        if ($entry->course_offering_id !== null) {
            WorkloadPolicies::assertWithinLimit($teaching, 'faculty_id', 'Teaching workload');
        }

        return response()->json([
            'designation' => $designation?->designation_name,
            'teaching_unit' => $policy?->teaching_unit,
            'research_unit' => $policy?->research_unit,
            'teaching' => $teaching,
            'research' => $policy === null ? null : WorkloadPolicies::assess(
                ResearchActivities::summary($entry->academic_term_id, $entry->faculty_id)['credited_workload'],
                (string) $policy->research_limit,
            ),
        ]);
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
            callback: fn () => $this->saveEntry($workloadSchedule->refresh(), $request->scheduleAttributes()),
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
            callback: fn () => $this->saveEntry($workloadSchedule->refresh(), $request->scheduleAttributes()),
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
                $term = AcademicTerm::query()->lockForUpdate()->findOrFail($workloadSchedule->academic_term_id);
                $entry = WorkloadSchedule::query()->forTerm($term->id)->lockForUpdate()->findOrFail($workloadSchedule->id);
                ScheduleVersions::draft($term, request()->user()->id);

                return $entry->delete();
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

    public function restore(WorkloadSchedule $workloadSchedule): JsonResponse
    {
        Gate::authorize('restore', $workloadSchedule);

        DB::transaction(function () use ($workloadSchedule): void {
            $term = AcademicTerm::query()->lockForUpdate()->findOrFail($workloadSchedule->academic_term_id);
            $entry = WorkloadSchedule::onlyTrashed()->forTerm($term->id)->lockForUpdate()->findOrFail($workloadSchedule->id);
            ScheduleVersions::draft($term, request()->user()->id);
            ScheduleValidation::validate($entry);
            $this->assertTeachingCapacity($entry);
            $entry->restore();
        }, 2);

        return response()->json(null, 204);
    }

    private function saveEntry(WorkloadSchedule $entry, array $attributes): WorkloadSchedule
    {
        $termIds = array_unique(array_filter([$entry->academic_term_id, $attributes['academic_term_id'] ?? null]));
        $terms = AcademicTerm::query()->whereKey($termIds)->orderBy('id')->lockForUpdate()->get();
        if ($terms->count() !== count($termIds) || $terms->contains(fn (AcademicTerm $term) => $term->isArchived())) {
            throw ValidationException::withMessages(['academic_term_id' => 'Select an active academic term.']);
        }
        foreach ($terms as $term) {
            ScheduleVersions::draft($term, request()->user()->id);
        }

        if ($entry->exists) {
            $entry = WorkloadSchedule::query()->lockForUpdate()->findOrFail($entry->id);
            if (! in_array($entry->academic_term_id, $termIds, true)) {
                throw ValidationException::withMessages(['academic_term_id' => 'The entry moved to another term. Reload and try again.']);
            }
        }

        $entry->fill($attributes);
        ScheduleValidation::validate($entry);
        $this->assertTeachingCapacity($entry);
        $entry->save();

        return $entry;
    }

    private function assertTeachingCapacity(WorkloadSchedule $entry): void
    {
        if ($entry->course_offering_id === null) {
            return;
        }
        $policy = WorkloadPolicies::facultyPolicy($entry->academic_term_id, $entry->faculty_id);
        if ($policy === null) {
            return;
        }

        $schedules = WorkloadSchedule::query()->forTerm($entry->academic_term_id)
            ->where('faculty_id', $entry->faculty_id);
        WorkloadPolicies::assertWithinLimit(WorkloadPolicies::assessTeaching($schedules, $policy, $entry), 'faculty_id', 'Teaching workload');
    }
}
