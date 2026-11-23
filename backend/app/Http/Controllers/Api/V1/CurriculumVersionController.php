<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\CurriculumVersion;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CurriculumVersionController
{
    public function index(Program $program): JsonResponse
    {
        Gate::authorize('view', $program);

        return response()->json(['data' => CurriculumVersion::query()->where('program_id', $program->id)
            ->orderByDesc('version')->with('courses')->get()]);
    }

    public function store(Request $request, Program $program): JsonResponse
    {
        Gate::authorize('update', $program);
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'clone_from' => ['nullable', 'uuid'],
        ]);

        return DB::transaction(function () use ($program, $input): JsonResponse {
            Program::query()->lockForUpdate()->findOrFail($program->id);
            $versions = CurriculumVersion::query()->where('program_id', $program->id);
            $source = isset($input['clone_from']) ? (clone $versions)->findOrFail($input['clone_from']) : null;
            if ($source?->status === 'draft') {
                throw ValidationException::withMessages(['clone_from' => 'Choose a published or retired version to clone.']);
            }
            $version = CurriculumVersion::query()->create([
                'program_id' => $program->id,
                'version' => (int) $versions->max('version') + 1,
                'name' => $input['name'],
                'status' => 'draft',
            ]);
            if ($source !== null) {
                $rows = DB::table('curriculum_placements')->where('curriculum_version_id', $source->id)->get()
                    ->map(fn ($row) => [...(array) $row, 'curriculum_version_id' => $version->id])->all();
                DB::table('curriculum_placements')->insert($rows);
            }

            return response()->json(['data' => $version->load('courses')], 201);
        });
    }

    public function update(Request $request, Program $program, string $curriculum): JsonResponse
    {
        Gate::authorize('update', $program);
        $input = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'placements' => ['sometimes', 'array', 'list', 'max:1000'],
            'placements.*.course_id' => ['required', 'uuid', 'distinct', Rule::exists('courses', 'id')->withoutTrashed()],
            'placements.*.college_year' => ['required', 'integer', 'between:1,4'],
            'placements.*.semester' => ['required', 'integer', 'between:1,3'],
        ]);

        return DB::transaction(function () use ($program, $curriculum, $input): JsonResponse {
            $version = $this->lockedVersion($program, $curriculum);
            if ($version->status !== 'draft') {
                throw ValidationException::withMessages(['curriculum' => 'Only draft curriculums can be edited.']);
            }
            if (isset($input['name'])) {
                $version->update(['name' => $input['name']]);
            }
            if (isset($input['placements'])) {
                $placements = collect($input['placements'])->mapWithKeys(fn ($row) => [
                    $row['course_id'] => ['college_year' => $row['college_year'], 'semester' => $row['semester']],
                ]);
                $version->courses()->sync($placements->all());
            }

            return response()->json(['data' => $version->load('courses')]);
        });
    }

    public function publish(Program $program, string $curriculum): JsonResponse
    {
        Gate::authorize('update', $program);

        return DB::transaction(function () use ($program, $curriculum): JsonResponse {
            $version = $this->lockedVersion($program, $curriculum);
            if ($version->status !== 'draft' || ! $version->courses()->exists()) {
                throw ValidationException::withMessages(['curriculum' => 'Publish a draft with at least one course placement.']);
            }
            $version->update(['status' => 'published']);

            return response()->json(['data' => $version->load('courses')]);
        });
    }

    public function retire(Program $program, string $curriculum): JsonResponse
    {
        Gate::authorize('update', $program);

        return DB::transaction(function () use ($program, $curriculum): JsonResponse {
            $version = $this->lockedVersion($program, $curriculum);
            if ($version->status !== 'published') {
                throw ValidationException::withMessages(['curriculum' => 'Only a published curriculum can be retired.']);
            }
            $version->update(['status' => 'retired']);

            return response()->json(['data' => $version->load('courses')]);
        });
    }

    private function lockedVersion(Program $program, string $id): CurriculumVersion
    {
        return CurriculumVersion::query()->where('program_id', $program->id)->lockForUpdate()->findOrFail($id);
    }
}
