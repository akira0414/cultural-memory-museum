<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class LoginHelper
{
    public static function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', function ($attribute, $value, $fail): void {
                if (strlen($value) > 72) $fail(__('密碼長度不正確。'));
            }],
        ];
    }

    public static function authenticate(#[\SensitiveParameter] array $data, ?string $ip, bool $useSession): User
    {
        $email = Str::lower(trim($data['email']));
        $key = 'login:'.hash('sha256', $email.'|'.$ip);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw new TooManyRequestsHttpException($seconds, __('嘗試次數過多，請於 :seconds 秒後再試。', ['seconds' => $seconds]));
        }

        $credentials = ['email' => $email, 'password' => $data['password']];
        $guard = Auth::guard('web');
        // App 僅驗證本次請求，不建立網站登入 Session。
        $success = $useSession ? $guard->attempt($credentials) : $guard->once($credentials);
        if (!$success) {
            RateLimiter::hit($key, 60);
            abort(401, __('電子郵件或密碼不正確。'));
        }

        RateLimiter::clear($key);
        return $guard->user();
    }
}
