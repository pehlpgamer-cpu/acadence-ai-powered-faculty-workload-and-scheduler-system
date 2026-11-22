<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\User\ReplaceUserRequest;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;

use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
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
    #[QueryParameter('filter[first_name]', type: 'string')]
    #[QueryParameter('filter[last_name]', type: 'string')]
    #[QueryParameter('filter[gender_id]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'last_name,-created_at')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $response = QueryBuilder::for(User::class)
            ->allowedFilters(
                'email',
                'first_name',
                'last_name',
                AllowedFilter::exact('gender_id')
            )
            ->defaultSort('last_name')
            ->allowedSorts('email', 'first_name', 'last_name', 'workload_hours', 'overload_priority', 'approved_at')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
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

        return response()->json(UserResource::make($user), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return response()->json(UserResource::make($user));
    }

    /**
     * Partially update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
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
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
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
