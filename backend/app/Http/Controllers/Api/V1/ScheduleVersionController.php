<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\AcademicTerm;
use App\Permissions\V1\Abilities;
use App\Services\ScheduleVersions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ScheduleVersionController
{
    public function index(AcademicTerm $academicTerm): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_VERSIONS_INDEX);

        return response()->json(ScheduleVersions::forTerm($academicTerm->id)->orderByDesc('version')->paginate(
            25, ['id', 'version', 'status', 'created_by', 'created_at', 'published_by', 'published_at', 'archived_at'],
        ));
    }

    public function show(AcademicTerm $academicTerm, int $version): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_VERSIONS_INDEX);
        $record = ScheduleVersions::forTerm($academicTerm->id)->where('id', $version)->first();
        abort_if($record === null, 404);
        $record->snapshot = $record->status === 'draft'
            ? ScheduleVersions::snapshot($academicTerm->id, validate: false)
            : json_decode($record->snapshot, true, flags: JSON_THROW_ON_ERROR);

        return response()->json($record);
    }

    public function store(Request $request, AcademicTerm $academicTerm): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_VERSIONS_MANAGE);
        $id = DB::transaction(fn () => ScheduleVersions::draft(
            AcademicTerm::query()->lockForUpdate()->findOrFail($academicTerm->id),
            $request->user()->id,
            startRevision: true,
        ), 2);

        return response()->json(['id' => $id], 201);
    }

    public function publish(Request $request, AcademicTerm $academicTerm, int $version): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_VERSIONS_PUBLISH);

        DB::transaction(function () use ($request, $academicTerm, $version): void {
            $term = AcademicTerm::query()->lockForUpdate()->findOrFail($academicTerm->id);
            $current = ScheduleVersions::current($term->id);
            if ($term->isArchived() || $current?->id !== $version || $current->status !== 'draft') {
                throw ValidationException::withMessages(['schedule_version' => 'Only the current draft of an active term can be published.']);
            }

            $snapshot = ScheduleVersions::snapshot($term->id);
            ScheduleVersions::forTerm($term->id)->where('id', $version)->update([
                'status' => 'published',
                'published_by' => $request->user()->id,
                'published_at' => now(),
                'updated_at' => now(),
                'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            ]);
        }, 2);

        return response()->json(null, 204);
    }

    public function archive(AcademicTerm $academicTerm, int $version): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULE_VERSIONS_MANAGE);

        $archived = ScheduleVersions::forTerm($academicTerm->id)->where('id', $version)->where('status', 'published')
            ->update(['status' => 'archived', 'archived_at' => now(), 'updated_at' => now()]);
        if (! $archived) {
            throw ValidationException::withMessages(['schedule_version' => 'Only a published schedule can be archived.']);
        }

        return response()->json(null, 204);
    }
}
