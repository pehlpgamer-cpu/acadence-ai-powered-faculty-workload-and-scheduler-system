<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Dedoc\Scramble\Attributes\QueryParameter;
use App\Models\AcademicTerm;
use App\Permissions\V1\Abilities;
use App\Services\AuditLog;
use App\Services\ScheduleVersions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ScheduleVersionController
{
    #[QueryParameter('page', type: 'int')]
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
        $record->snapshot = ScheduleVersions::contents($academicTerm->id, $record);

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

        AuditLog::record('schedule_version.drafted', 'schedule_version', $id, termId: $academicTerm->id);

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
            AuditLog::record('schedule_version.published', 'schedule_version', $version, context: [
                'version' => $current->version,
                'entries' => count($snapshot['entries']),
            ], termId: $term->id);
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
        AuditLog::record('schedule_version.archived', 'schedule_version', $version, termId: $academicTerm->id);

        return response()->json(null, 204);
    }
}
