<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Dedoc\Scramble\Attributes\QueryParameter;
use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\SaveSchedulingWindowRequest;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Permissions\V1\Abilities;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class SchedulingWindowController
{
    #[QueryParameter('page', type: 'int')]
    public function index(AcademicTerm $academicTerm): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULING_WINDOWS_MANAGE);

        return response()->json($this->windows($academicTerm)->orderBy('day')->orderBy('time_start')->orderBy('id')->paginate(25));
    }

    public function store(SaveSchedulingWindowRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        $attributes = $request->validated();
        $faculty = $attributes['faculty_id'] ?? null;
        if ($faculty !== null && ! User::role(RoleRecords::ROLES['professor']['name'])->whereKey($faculty)->exists()) {
            throw ValidationException::withMessages(['faculty_id' => 'Select a faculty member.']);
        }

        $id = DB::transaction(function () use ($academicTerm, $attributes) {
            $this->requireActiveTerm($academicTerm);

            return DB::table('scheduling_windows')->insertGetId([
                ...$attributes, 'academic_term_id' => $academicTerm->id,
            ]);
        }, 2);

        return response()->json(['id' => $id], 201);
    }

    public function destroy(AcademicTerm $academicTerm, int $window): JsonResponse
    {
        Gate::authorize(Abilities::SCHEDULING_WINDOWS_MANAGE);

        DB::transaction(function () use ($academicTerm, $window): void {
            $this->requireActiveTerm($academicTerm);
            abort_unless($this->windows($academicTerm)->where('id', $window)->delete(), 404);
        }, 2);

        return response()->json(null, 204);
    }

    private function windows(AcademicTerm $term): Builder
    {
        return DB::table('scheduling_windows')->where('academic_term_id', $term->id);
    }

    private function requireActiveTerm(AcademicTerm $term): void
    {
        if (AcademicTerm::query()->lockForUpdate()->findOrFail($term->id)->isArchived()) {
            throw ValidationException::withMessages(['academic_term_id' => 'This academic term is archived.']);
        }
    }
}
