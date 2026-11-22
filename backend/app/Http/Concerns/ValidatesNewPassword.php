<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use Illuminate\Validation\Rules\Password;

/**
 * One password policy for registration and resets (OWASP: length over complexity,
 * plus a breached-password check).
 *
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html#implement-proper-password-strength-controls
 */
trait ValidatesNewPassword
{
    /**
     * @return list<mixed>
     */
    protected function newPasswordRules(): array
    {
        return [
            'required',
            'string',
            'confirmed',
            Password::min(15)->max(64)->letters()->mixedCase()->numbers()->symbols()->uncompromised(),
        ];
    }
}
