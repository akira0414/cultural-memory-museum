<?php

return [
    // Local arithmetic challenges are for development only. Production requires Turnstile.
    'recovery_verification' => env('RECOVERY_VERIFICATION', 'local'),
    'turnstile' => ['site_key' => env('TURNSTILE_SITE_KEY'), 'secret_key' => env('TURNSTILE_SECRET_KEY')],
];
