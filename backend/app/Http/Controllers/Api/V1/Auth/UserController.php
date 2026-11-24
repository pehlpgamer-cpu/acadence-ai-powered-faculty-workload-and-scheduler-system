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
