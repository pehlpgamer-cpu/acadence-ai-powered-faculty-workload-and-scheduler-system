<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Requests\Api\V1\StoreRoleRequest;
use App\Http\Requests\Api\V1\UpdateRoleRequest;
use App\Http\Resources\Api\V1\RoleResource;
use App\Models\Role;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class RoleController
{
    /**
     * Display a listing of the resource.
     */
    #[QueryParameter('filter[name]', type: 'string')]
    #[QueryParameter('sort', type: 'string', example: 'name,-created_at')]
    public function index(): JsonResponse
    {
        $response = QueryBuilder::for(Role::class)
            ->allowedFilters(
                'name'
            )
            ->defaultSort('name')
            ->allowedSorts('name')
            ->paginate()
            ->appends(request()->query());

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = DB::transaction(
            callback: function () use ($request) {
                return Role::query()->create([
                    ...$request->validated(),
                    'guard_name' => 'web',
                ]);
            },
            attempts: 2
        );

        return response()->json(RoleResource::make($role), 201);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function show(Role $role): JsonResponse
    {
        return response()->json(RoleResource::make($role));
    }

    /**
     * Update the specified resource in storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        DB::transaction(
            callback: function () use ($request, $role) {
                $role->update($request->validated());
            },
            attempts: 2
        );

        return response()->json(RoleResource::make($role->refresh()));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[PathParameter(type: 'string', format: 'uuid', example: '550e8400-e29b-41d4-a716-446655440000')]
    public function destroy(Role $role): JsonResponse
    {
        $isSuccessful = DB::transaction(
            callback: function () use ($role) {
                return $role->delete();
            },
            attempts: 2
        );

        if ($isSuccessful) {
            return response()->json([
                'message' => "successfully deleted role $role->id",
            ]);
        }

        return response()->json(
            data: [
                'message' => "role $role->id not found",
            ],
            status: 404
        );
    }
}
