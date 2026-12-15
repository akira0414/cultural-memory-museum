<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use App\Services\RecoveryVerification;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountRecoveryController
{
    public const RESET_SENT = '若此電子郵件已註冊，我們會寄出密碼重設連結。請檢查信箱與垃圾郵件，並稍候 60 秒再申請。';

    /**
     * 顯示電子郵件驗證通知頁面，若使用者已驗證則導向會員頁面。
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) return redirect()->intended(route('member'));
        return view('auth.verify-email');
    }

    /**
     * 驗證使用者的電子郵件地址。
     * @param \Illuminate\Foundation\Auth\EmailVerificationRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        if (str_starts_with(parse_url($request->session()->get('url.intended', ''), PHP_URL_PATH) ?? '', '/email/verify')) {
            $request->session()->forget('url.intended');
        }
        return redirect()->intended(route('member'))->with('status', __('電子郵件驗證完成，現在可以分享你的記憶。'));
    }

    /**
     * 重新寄送電子郵件驗證。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) return redirect()->route('member');
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            Log::error('Verification mail transport failed. Check server mail configuration.');
            return back()->with('status', __('驗證郵件暫時無法寄出，請稍後再試。'));
        }
        return back()->with('status', __('已重新寄送驗證郵件，請檢查信箱與垃圾郵件。'));
    }

    /**
     * 顯示忘記密碼表單。
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\RecoveryVerification $verification
     * @return \Illuminate\View\View
     */
    public function forgot(Request $request, RecoveryVerification $verification)
    {
        return response()->view('auth.forgot-password', ['challenge' => $verification->issue($request)])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * 發送密碼重設連結。
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\RecoveryVerification $verification
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sendReset(Request $request, RecoveryVerification $verification)
    {
        $this->normalizeEmail($request);
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:254']]);
        $verification->validate($request);
        $emailKey = 'recovery-email:'.hash('sha256', $data['email']);
        // Keep the same public response for unknown addresses and broker throttling.
        try {
            Cache::lock('recovery-send:'.hash('sha256', $data['email']), 30)->get(function () use ($emailKey, $data): void {
                if (RateLimiter::tooManyAttempts($emailKey, 3)) return;
                RateLimiter::hit($emailKey, 3600);
                Password::sendResetLink($data);
            });
        } catch (TransportExceptionInterface $exception) {
            Log::error('Password reset mail transport failed. Check server mail configuration.');
        }
        return redirect()->route('password.request')->with('status', __(self::RESET_SENT))->with('recovery_retry_at', now()->addSeconds(60)->timestamp);
    }

    /**
     * 顯示密碼重設表單。
     * @param \Illuminate\Http\Request $request
     * @param string $token
     * @return \Illuminate\View\View
     */
    public function resetForm(Request $request, string $token)
    {
        $email = $request->query('email');
        $user = is_string($email) && strlen($email) <= 254 ? User::where('email', Str::lower(trim($email)))->first() : null;
        if (!$user || !Password::tokenExists($user, $token)) {
            return response()->view('auth.reset-link-invalid', [], 422);
        }
        return response()->view('auth.reset-password', ['email' => $user->email, 'token' => $token])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * 重設密碼。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reset(Request $request)
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'token' => ['required', 'string', 'max:256'],
            'password' => PasswordRules::confirmed(),
        ], ['password.confirmed' => __('兩次輸入的密碼不一致。')], ['email' => __('電子郵件'), 'password' => __('密碼')]);
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PasswordReset) {
            return back()->withErrors(['email' => __('密碼重設連結無效或已過期，請重新申請。')])->withInput($request->only('email'));
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', __('密碼已更新，請使用新密碼登入。其他已登入的工作階段將失效。'));
    }

    /**
     * 正規化電子郵件地址。
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) $request->merge(['email' => Str::lower(trim($request->input('email')))]);
    }
}
