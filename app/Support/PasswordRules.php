<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    public static function confirmed(): array
    {
        return ['required', 'string', 'confirmed', Password::min(12)->letters()->numbers(),
            function ($attribute, $value, $fail): void {
                if (strlen($value) > 72) $fail('密碼不得超過 72 個位元組。');
            }];
    }
}
