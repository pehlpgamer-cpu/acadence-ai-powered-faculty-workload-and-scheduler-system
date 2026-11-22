<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\AuditLog;
use App\Traits\ApiResponses;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Password recovery by emailed link. The link opens the SPA (FRONTEND_URL/reset-password).
 */
final class PasswordResetController
{
    use ApiResponses;

    /**
     * Same answer whether or not the email exists, so accounts cannot be discovered.
     */
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->safe()->only('email'));
        AuditLog::record('auth.password_reset_requested', context: [
            'email' => $request->validated('email'),
            'status' => $status,
        ]);

        return $this->ok('If that email is registered, a reset link is on its way.');
    }

    /**
     * Sets the new password and signs every device out by revoking all tokens.
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->safe()->only(['email', 'password', 'password_confirmation', 'token']),
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
                AuditLog::record('auth.password_reset', 'user', $user->getKey(), actorId: $user->getKey());
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return $this->ok('Your password has been reset. Sign in with the new password.');
    }
}
