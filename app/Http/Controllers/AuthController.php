<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use App\Support\LoginHelper;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Str;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController
{
    /**
     * 顯示登入表單，並在 query string 中包含 next=upload 時，將下一步導向設定為上傳頁面。
     * @throws \Illuminate\Validation\ValidationException
     * @return \Illuminate\View\View
     */
    public function loginForm(Request $request): View
    {
        if ($request->query('next') === 'upload') $request->session()->put('url.intended', route('upload'));
        return view('auth.login');
    }

    /**
     * 顯示註冊表單。
     * @throws \Illuminate\Validation\ValidationException
     * @return \Illuminate\View\View
     */
    public function registerForm(): View { return view('auth.register'); }

    /**
     * 處理使用者註冊，並在成功後登入使用者，若驗證郵件寄送失敗，會提示使用者稍後重新寄送。
     * @throws \Illuminate\Validation\ValidationException
     * @return \Illuminate\Http\RedirectResponse
     */
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => PasswordRules::confirmed(),
        ], ['email.unique' => __('auth.email_taken'), 'password.confirmed' => __('auth.password_mismatch')],
            ['name' => __('auth.display_name'), 'email' => __('auth.email'), 'password' => __('auth.password')]);
        try {
            $user = User::create($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => __('auth.email_taken')]);
        }
        Auth::login($user);
        $this->refreshSession($request, $user);
        try {
            event(new Registered($user));
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
            \Illuminate\Support\Facades\Log::error('Verification mail transport failed. Check server mail configuration.');
            return redirect()->route('verification.notice')->with('status', __('auth.registered_mail_failed'));
        }
        return redirect()->route('verification.notice')->with('status', __('auth.registered'));
    }

    /**
     * 顯示登入表單。
     * @throws \Illuminate\Validation\ValidationException
     * @return \Illuminate\View\View
     */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(LoginHelper::rules());
        try {
            $user = LoginHelper::authenticate($data, $request->ip(), useSession: true);
        } catch (HttpException $exception) {
            if (!in_array($exception->getStatusCode(), [401, 429], true)) throw $exception;
            throw ValidationException::withMessages(['email' => $exception->getMessage()]);
        }
        $this->refreshSession($request, $user);
        if (!$user->hasVerifiedEmail()) {
            $intendedPath = parse_url($request->session()->get('url.intended', ''), PHP_URL_PATH) ?? '';
            if (str_starts_with($intendedPath, '/email/verify/')) return redirect()->intended(route('verification.notice'));
            return redirect()->route('verification.notice');
        }
        return redirect()->intended(route('member'))->with('status', __('auth.logged_in'));
    }

    /**
     * 登出使用者，並清除 session 與 CSRF token。
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        $request->session()->put('locale', app()->getLocale());
        return redirect()->route('home')->with('status', __('auth.logged_out'));
    }

    private function refreshSession(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard()->hashPasswordForCookie($user->getAuthPassword()));
    }
}
