<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\Room;
use App\Models\User;
use App\Permissions\V1\Abilities;
use App\Services\ScheduleVersions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WorkloadCalendarController
{
    public function __invoke(Request $request, AcademicTerm $academicTerm): JsonResponse
    {
        $user = $request->user();
        $global = $user->can(Abilities::WORKLOAD_SCHEDULES_INDEX);
        abort_unless($global || $user->can(Abilities::WORKLOAD_SCHEDULES_OWNER_INDEX), 403);
        $params = $request->validate(['version' => 'sometimes|integer', 'view' => 'sometimes|in:faculty,room,section,all', 'resource' => 'sometimes|string|max:100']);
        $global = $global && ! $request->boolean('personal');
        $view = $global ? ($params['view'] ?? 'faculty') : 'faculty';
        $versions = ScheduleVersions::forTerm($academicTerm->id)
            ->when(! $global, fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('version')->get(['id', 'version', 'status']);
        $version = isset($params['version']) ? $versions->firstWhere('id', $params['version']) : $versions->first();
        abort_if(isset($params['version']) && ! $version, 404);
        $live = $global && (! $version || $version->status === 'draft');
        $contents = $version ? ScheduleVersions::contents($academicTerm->id, ScheduleVersions::forExportOrFail($academicTerm->id, $version->id, $global))
            : ($live ? json_decode(json_encode(ScheduleVersions::snapshot($academicTerm->id, false), JSON_THROW_ON_ERROR), true) : ['entries' => [], 'faculty_workloads' => []]);
        $faculty = collect($contents['faculty_workloads']);
        $entries = collect($contents['entries']);
        if ($view === 'all') {
            return response()->json([
                'versions' => $versions,
                'version' => $version,
                'live' => $live && ! $academicTerm->isArchived(),
                'faculty' => null,
                'entries' => $entries->values(),
                'research_faculty' => $faculty->values(),
            ]);
        }


        $resourceKey = match ($view) {
            'faculty' => 'faculty_id', 'room' => 'room_id', 'section' => 'course_offering.college_section_id'
        };
        if (! $global) {
            $options = collect([$user->id => $user->name]);
        } elseif ($view === 'faculty') {
            $options = $faculty->pluck('faculty_name', 'faculty_id');
            if ($live) {
                $options = $options->union(User::role('professor')->pluck('name', 'id'));
            }
        } elseif ($view === 'room') {
            $options = $entries->whereNotNull('room_id')->pluck('room.name', 'room_id');
            if ($live) {
                $options = $options->union(Room::query()->pluck('name', 'id'));
            }
        } else {
            $options = $entries->filter(fn ($e) => data_get($e, $resourceKey))->pluck('course_offering.college_section.label', $resourceKey);
            if ($live) {
                $options = $options->union(CollegeSection::query()->where('academic_term_id', $academicTerm->id)->get()->pluck('label', 'id'));
            }
        }
        $options = $options->sort(SORT_NATURAL | SORT_FLAG_CASE);
        $id = $global ? ($params['resource'] ?? $options->keys()->first()) : $user->id;
        $member = $view === 'faculty' ? $faculty->firstWhere('faculty_id', $id) : null;

        return response()->json([
            'versions' => $versions, 'version' => $version, 'live' => $live && ! $academicTerm->isArchived(),
            'resources' => $options->map(fn ($label, $key) => ['value' => (string) $key, 'label' => $label])->values(),
            'resource' => (string) $id, 'faculty' => $member,
            'entries' => $options->has($id ?? '') ? $entries->where($resourceKey, $id)->values() : [],
        ]);
    }
}
