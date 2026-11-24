<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Const\RoleRecords;
use App\Http\Requests\Api\V1\Auth\LoginUserRequest;
use App\Http\Requests\Api\V1\Auth\RegisterUserRequest;
use App\Models\User;
use App\Services\AuditLog;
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
            $user = User::query()->create($request->safe()->except(['device_name']));

            $user->assignRole(RoleRecords::ROLES['professor']['name']);

            return $user;
        });
        AuditLog::record('auth.registered', 'user', $user->getKey(), actorId: $user->getKey());

        return $this->ok(
            'Registered successfully',
            $this->tokenData($user, $request->validated('device_name', 'api-token')),
        );
    }

    /**
     * Throttled per email and IP (see AppServiceProvider). Failures are audited with the
     * attempted email only; the password never leaves this method.
     */
    public function login(LoginUserRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            AuditLog::record('auth.login_failed', context: ['email' => $request->validated('email')]);

            return $this->error('Invalid credentials', 401);
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $request->validated('password')])->save();
        }
        AuditLog::record('auth.login', 'user', $user->getKey(), actorId: $user->getKey());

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
            'public_id' => $user->public_id,
            ...$user->only(['first_name', 'middle_name', 'last_name', 'major', 'birth_date', 'gender_id']),
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        AuditLog::record('auth.logout', 'user', $request->user()->getKey());

        return $this->ok('Successfully logged out');
    }

    /**
     * Tokens expire after sanctum.expiration minutes; the SPA signs in again on 401.
     *
     * @return array{access_token: string, token_type: string, expires_at: string|null}
     */
    private function tokenData(User $user, string $deviceName): array
    {
        $minutes = config('sanctum.expiration');
        $expiresAt = $minutes === null ? null : now()->addMinutes((int) $minutes);

        return [
            'access_token' => $user->createToken($deviceName, ['*'], $expiresAt)->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt?->toIso8601String(),
        ];
    }
}
