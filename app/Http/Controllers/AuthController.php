<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController
{
    public function loginForm(Request $request): View
    {
        if ($request->query('next') === 'upload') $request->session()->put('url.intended', route('upload'));
        return view('auth.login');
    }
    public function registerForm(): View { return view('auth.register'); }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => PasswordRules::confirmed(),
        ], ['email.unique' => '此電子郵件已註冊。', 'password.confirmed' => '兩次輸入的密碼不一致。'],
            ['name' => '公開顯示名稱', 'email' => '電子郵件', 'password' => '密碼']);
        try {
            $user = User::create($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => '此電子郵件已註冊。']);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie($user->getAuthPassword()));
        try {
            event(new Registered($user));
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
            \Illuminate\Support\Facades\Log::error('Verification mail transport failed. Check server mail configuration.');
            return redirect()->route('verification.notice')->with('status', '帳號已建立，但驗證郵件暫時無法寄出，請稍後重新寄送。');
        }
        return redirect()->route('verification.notice')->with('status', '註冊成功，請使用驗證郵件完成電子郵件驗證。');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:254'], 'password' => ['required', 'string',
            function ($attribute, $value, $fail): void { if (strlen($value) > 72) $fail('密碼長度不正確。'); }]]);
        $data['email'] = Str::lower(trim($data['email']));
        $key = 'login:'.hash('sha256', $data['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => '嘗試次數過多，請於 '.RateLimiter::availableIn($key).' 秒後再試。']);
        }
        if (!Auth::attempt($data)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => '電子郵件或密碼不正確。']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie(Auth::user()->getAuthPassword()));
        if (!Auth::user()->hasVerifiedEmail()) {
            $intendedPath = parse_url($request->session()->get('url.intended', ''), PHP_URL_PATH) ?? '';
            if (str_starts_with($intendedPath, '/email/verify/')) return redirect()->intended(route('verification.notice'));
            return redirect()->route('verification.notice');
        }
        return redirect()->intended(route('member'))->with('status', '已成功登入。');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('home')->with('status', '已登出。');
    }
}
