<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\User\ReplaceUserRequest;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;

use App\Http\Resources\Api\V1\UserResource;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Services\AuditLog;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[email]', type: 'string')]
    #[QueryParameter('filter[name]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'name,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $response = QueryBuilder::for(User::class)
            ->allowedFilters(AllowedFilter::partial('email'), AllowedFilter::partial('name'))
            ->defaultSort('name', 'id')
            ->allowedSorts('name', 'email', 'created_at', 'id')
            ->paginate(columns: ['id', 'public_id', 'name', 'email', 'created_at'])
            ->appends(request()->query());

        return response()->json($response);
    }

    public function facultyIndex(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:128'],
            'status' => ['sometimes', 'in:active,archived,all'],
        ]);

        $query = User::role(RoleRecords::ROLES['professor']['name']);
        match ($filters['status'] ?? 'active') {
            'archived' => $query->onlyTrashed(),
            'all' => $query->withTrashed(),
            default => null,
        };

        if (filled($filters['q'] ?? null)) {
            $search = '%'.addcslashes(trim($filters['q']), '\\%_').'%';
            $query->where(fn ($rows) => $rows->whereLike('name', $search)
                ->orWhereLike('email', $search)->orWhereLike('major', $search));
        }

        $columns = ['id', 'public_id', 'name', 'email', 'major', 'deleted_at'];
        if ($request->user()->can('users.update')) {
            array_push($columns, 'first_name', 'middle_name', 'last_name', 'birth_date', 'gender_id',
                'workload_hours', 'overload_priority', 'approved_at');
        }

        return response()->json($query->orderBy('name')->orderBy('id')->paginate(20, $columns)->withQueryString());
    }

    public function archiveFaculty(User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $faculty = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->assertFacultyLifecycleAllowed($faculty);

            $activeTerms = AcademicTerm::query()->active()->pluck('id')->all();
            abort_if(
                WorkloadSchedule::query()->forTerm($activeTerms)->where('faculty_id', $faculty->id)->exists()
                    || DB::table('research_activities')->whereIn('academic_term_id', $activeTerms)
                        ->where('faculty_id', $faculty->id)->exists(),
                409,
                'Reassign any workload and research in active terms before archiving this faculty account.',
            );

            $faculty->tokens()->delete();
            $faculty->forceFill(['remember_token' => null])->save();
            $faculty->delete();
            AuditLog::record('faculty.archived', 'user', $faculty->id);
        }, 2);

        return response()->json(null, 204);
    }

    public function restoreFaculty(User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $faculty = User::onlyTrashed()->lockForUpdate()->findOrFail($user->id);
            $this->assertFacultyLifecycleAllowed($faculty);
            $faculty->restore();
            AuditLog::record('faculty.restored', 'user', $faculty->id);
        }, 2);

        return response()->json(null, 204);
    }

    private function assertFacultyLifecycleAllowed(User $faculty): void
    {
        abort_unless($faculty->hasRole(RoleRecords::ROLES['professor']['name']), 404);
        abort_if($faculty->getRoleNames()->count() !== 1 || request()->user()->is($faculty),
            409, 'Only accounts with the faculty role alone can be archived or restored here.');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = DB::transaction(
            callback: function () use ($request): User {
                $user = User::query()->create($request->safe()->except('role'));
                $user->assignRole($request->validated('role', RoleRecords::ROLES['professor']['name']));

                return $user;
            },
            attempts: 2
        );

        return response()->json(UserResource::make($user->refresh()), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'integer', example: 1)]
    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return response()->json(UserResource::make($user));
    }

    /**
     * Partially update the specified resource in storage.
     */
    #[PathParameter(type: 'integer', example: 1)]
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $user) {
                $user->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(UserResource::make($user->refresh()));
    }

    public function replace(ReplaceUserRequest $request, User $user): JsonResponse
    {
        DB::transaction(
            callback: fn () => $user->update($request->validated()),
            attempts: 2
        );

        return response()->json(UserResource::make($user->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'integer', example: 1)]
    public function destroy(User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        $isSuccessful = DB::transaction(
            callback: function () use ($user) {
                return $user->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted user $user->id",
            ]);
        }

        return response()->json(
            data: [
                'message' => "user $user->id not found",
            ],
            status: 404
        );
    }
}
