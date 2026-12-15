<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    public const MIN_LENGTH = 12;

    public static function confirmed(): array
    {
        return ['required', 'string', 'confirmed', Password::min(self::MIN_LENGTH)->letters()->numbers(),
            function ($attribute, $value, $fail): void {
                if (strlen($value) > 72) $fail(__('auth.password_bytes'));
            }];
    }
}
