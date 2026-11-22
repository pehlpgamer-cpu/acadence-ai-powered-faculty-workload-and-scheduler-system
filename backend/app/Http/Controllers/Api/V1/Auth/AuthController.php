<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\Auth\LoginUserRequest;
use App\Http\Requests\Api\V1\Auth\RegisterUserRequest;
use App\Models\User;
use App\Traits\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class AuthController
{
    use ApiResponses;

    public function register(RegisterUserRequest $request): JsonResponse
    {
        // Self-registration always yields the least-privileged role.
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create($request->safe()->only([
                'name',
                'email',
                'password',
            ]));

            $user->assignRole(RoleRecords::ROLES['professor']['name']);

            return $user;
        });

        return $this->ok(
            'Registered successfully',
            $this->tokenData($user, $request->validated('device_name', 'api-token')),
        );
    }

    public function login(LoginUserRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return $this->error('Invalid credentials', 401);
        }

        return $this->ok(
            'Login successful',
            $this->tokenData($user, $request->validated('device_name', 'api-token')),
        );
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Roles and permissions let the SPA hide actions the API would reject (403).
        return $this->ok('User retrieved', [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok('Successfully logged out');
    }

    /**
     * @return array{access_token: string, token_type: string}
     */
    private function tokenData(User $user, string $deviceName): array
    {
        return [
            'access_token' => $user->createToken($deviceName)->plainTextToken,
            'token_type' => 'Bearer',
        ];
    }
}
