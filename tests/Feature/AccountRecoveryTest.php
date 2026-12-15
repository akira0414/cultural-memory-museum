<?php

namespace Tests\Feature;

use App\Http\Controllers\AccountRecoveryController;
use App\Models\User;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    private const OLD = 'OriginalPassword2026!';
    private const NEW = 'ChangedPassword2026!';

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate:fresh', ['--force' => true]);
        Notification::fake();
    }

    private function user(bool $verified = false): User
    {
        $user = User::create(['name' => '驗收會員', 'email' => 'flow@example.test', 'password' => self::OLD]);
        if ($verified) $user->markEmailAsVerified();
        return $user;
    }

    private function verification(User $user, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes),
            ['id' => $user->id, 'hash' => sha1($user->email)]);
    }

    private function resetPayload(User $user, string $token): array
    {
        return ['email' => $user->email, 'token' => $token, 'password' => self::NEW, 'password_confirmation' => self::NEW];
    }

    private function challengePayload(string $email, bool $wait = true): array
    {
        $response = $this->get('/forgot-password')->assertOk();
        $challenge = $response->viewData('challenge');
        [$left, $right] = explode(' + ', $challenge['question']);
        if ($wait) $this->travel(3)->seconds();
        return ['email' => $email, 'challenge_nonce' => $challenge['nonce'], 'security_answer' => (string) ((int) $left + (int) $right)];
    }

    private function recover(string $email)
    {
        return $this->post('/forgot-password', $this->challengePayload($email));
    }

    public function test_registration_sends_verification_and_blocks_upload_until_signed_link_is_used(): void
    {
        $this->get('/upload')->assertRedirect(route('login'));
        $this->post('/register', ['name' => '測試', 'email' => 'FLOW@EXAMPLE.TEST',
            'password' => self::OLD, 'password_confirmation' => self::OLD])->assertRedirect(route('verification.notice'));
        $user = User::firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertNull($user->email_verified_at);
        $this->get('/email/verify')->assertOk()->assertSee($user->email);
        $this->get('/member')->assertOk()->assertSee('驗證電子郵件');
        $this->get('/upload')->assertRedirect(route('verification.notice'));
        $this->post('/upload', ['title' => '不應建立'])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('archive_items', 0);
        $this->get($this->verification($user))->assertRedirect(route('upload'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/upload')->assertOk();
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertRedirect(route('member'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_tampered_wrong_account_and_unsigned_verification_links_fail(): void
    {
        $user = $this->user(); $this->actingAs($user);
        $this->get($this->verification($user, -1))->assertForbidden();
        $this->get($this->verification($user).'tampered')->assertForbidden();
        $this->get('/email/verify/'.$user->id.'/'.sha1($user->email))->assertForbidden();
        $wrongHash = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('wrong@example.test')]);
        $this->get($wrongHash)->assertForbidden();
        $other = User::create(['name' => '他人', 'email' => 'other@example.test', 'password' => self::OLD]);
        $this->actingAs($other)->get($this->verification($user))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_survives_login_and_cannot_be_reused_for_a_different_account(): void
    {
        $user = $this->user(); $url = $this->verification($user);
        $this->get($url)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertRedirect($url);
        $this->get('/email/verify')->assertOk();
        $this->get($url)->assertRedirect(route('member'));
        $timestamp = $user->fresh()->email_verified_at;
        $this->get($url)->assertRedirect(route('member'));
        $this->assertEquals($timestamp, $user->fresh()->email_verified_at);
    }

    public function test_resend_is_authenticated_rate_limited_and_skips_verified_accounts(): void
    {
        $this->post('/email/verification-notification')->assertRedirect(route('login'));
        $user = $this->user(); $this->actingAs($user);
        $this->from('/email/verify')->post('/email/verification-notification')->assertRedirect('/email/verify');
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
        $this->post('/email/verification-notification')->assertStatus(429);
        $this->travel(61)->seconds();
        $user->markEmailAsVerified();
        $this->post('/email/verification-notification')->assertRedirect(route('member'));
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
        $this->withSession(['url.intended' => route('member')]);
        $this->get('/email/verify')->assertRedirect(route('member'));
    }

    public function test_forgot_password_is_generic_case_normalized_and_throttles_email_delivery(): void
    {
        $user = $this->user(true);
        $this->get('/login')->assertOk()->assertSee('忘記密碼');
        $this->get('/forgot-password')->assertOk();
        $this->recover(strtoupper($user->email))
            ->assertRedirect('/forgot-password')->assertSessionHas('status', __(AccountRecoveryController::RESET_SENT));
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) { $token = $notification->token; return true; });
        $row = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotSame($token, $row->token);
        $this->assertTrue(Hash::check($token, $row->token));
        $this->recover($user->email)->assertSessionHas('status', __(AccountRecoveryController::RESET_SENT));
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        $this->recover('unknown@example.test')->assertSessionHas('status', __(AccountRecoveryController::RESET_SENT));
        $this->assertDatabaseCount('password_reset_tokens', 1);
        $this->post('/forgot-password', ['email' => 'wrong'])->assertSessionHasErrors('email');
    }

    public function test_reset_changes_hash_consumes_token_and_requires_new_password_login(): void
    {
        $user = $this->user(true); $oldHash = $user->password; $token = Password::createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $this->get($url)->assertOk()->assertSee('設定新密碼')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post('/reset-password', $this->resetPayload($user, $token))->assertRedirect(route('login'));
        $user->refresh();
        $this->assertNotSame($oldHash, $user->password);
        $this->assertTrue(Hash::check(self::NEW, $user->password));
        $this->assertFalse(Hash::check(self::OLD, $user->password));
        $this->assertNotEmpty($user->remember_token);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertGuest();
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->get($url)->assertStatus(422)->assertSee('重設連結已失效');
        $this->post('/reset-password', $this->resetPayload($user, $token))->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => self::NEW])->assertRedirect(route('member'));
        $this->get('/member')->assertOk();
    }

    public function test_reset_rejects_expired_invalid_wrong_account_and_weak_or_unconfirmed_passwords(): void
    {
        $user = $this->user(); $token = Password::createToken($user); $oldHash = $user->password;
        $this->post('/reset-password', array_replace($this->resetPayload($user, $token), ['password' => 'short', 'password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/reset-password', array_replace($this->resetPayload($user, $token), ['password' => str_repeat('a', 73).'1']))->assertSessionHasErrors('password');
        $this->post('/reset-password', $this->resetPayload($user, 'invalid'))->assertSessionHasErrors('email');
        $this->post('/reset-password', array_replace($this->resetPayload($user, $token), ['email' => 'unknown@example.test']))->assertSessionHasErrors('email');
        DB::table('password_reset_tokens')->update(['created_at' => now()->subMinutes(61)]);
        $this->post('/reset-password', $this->resetPayload($user, $token))->assertSessionHasErrors('email');
        $this->assertSame($oldHash, $user->fresh()->password);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertStatus(422);
    }

    public function test_new_reset_request_invalidates_older_link_and_does_not_verify_email(): void
    {
        $user = $this->user(); $old = Password::createToken($user);
        $this->travel(61)->seconds();
        $this->recover($user->email);
        $new = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$new) { $new = $notification->token; return true; });
        $this->assertFalse(Password::tokenExists($user, $old));
        $this->assertTrue(Password::tokenExists($user, $new));
        $this->post('/reset-password', $this->resetPayload($user, $new))->assertRedirect(route('login'));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->post('/login', ['email' => $user->email, 'password' => self::NEW])->assertRedirect(route('verification.notice'));
    }

    public function test_changed_password_revokes_an_existing_session_even_on_public_routes(): void
    {
        $user = $this->user(true);
        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertRedirect(route('member'));
        $user->forceFill(['password' => self::NEW])->save();
        Auth::forgetGuards();
        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_real_notifications_render_chinese_mail_using_configured_origin(): void
    {
        // Restore actual notification/mail channels to cover templates and transport integration.
        Notification::swap(new \Illuminate\Notifications\ChannelManager($this->app));
        $user = $this->user();
        $this->withHeader('Host', 'untrusted.example');
        $this->recover($user->email)->assertRedirect();
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->first()->getOriginalMessage();
        $this->assertSame('重設密碼｜線上文化博物館', $message->getSubject());
        $this->assertStringContainsString(config('app.url').'/reset-password/', $message->getHtmlBody());
        $this->assertStringNotContainsString('untrusted.example', $message->getHtmlBody());
        $user->sendEmailVerificationNotification();
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $this->assertSame('驗證電子郵件｜線上文化博物館', $messages->last()->getOriginalMessage()->getSubject());
        $this->assertStringContainsString(config('app.url').'/email/verify/', $messages->last()->getOriginalMessage()->getHtmlBody());
    }

    public function test_legacy_sessions_without_password_fingerprints_require_login_again(): void
    {
        $user = $this->user(true);
        $this->actingAs($user);
        session()->forget('password_hash_web');
        $this->get('/member')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_request_and_reset_endpoints_have_route_rate_limits(): void
    {
        for ($i = 0; $i < 5; $i++) $this->recover('unknown@example.test')->assertRedirect();
        $this->post('/forgot-password', ['email' => 'unknown@example.test'])->assertStatus(429)->assertSee('操作次數較多');
        // This route has its own bucket, independent from requesting a reset email.
        for ($i = 0; $i < 10; $i++) $this->post('/reset-password', [])->assertSessionHasErrors('email');
        $this->post('/reset-password', [])->assertStatus(429);
    }

    public function test_recovery_requires_correct_single_use_session_challenge(): void
    {
        $user = $this->user();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasErrors('security_answer');
        $payload = $this->challengePayload($user->email);
        $this->post('/forgot-password', array_replace($payload, ['security_answer' => '99']))->assertSessionHasErrors('security_answer');
        $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        Notification::assertNothingSent();
        $payload = $this->challengePayload($user->email);
        $this->post('/forgot-password', $payload)->assertSessionHas('status', __(AccountRecoveryController::RESET_SENT));
        $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_recovery_rejects_expired_too_fast_honeypot_and_other_session_challenges(): void
    {
        $user = $this->user();
        $payload = $this->challengePayload($user->email, false);
        $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        $payload = $this->challengePayload($user->email);
        $this->travel(301)->seconds();
        $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        $payload = $this->challengePayload($user->email);
        $this->post('/forgot-password', array_replace($payload, ['website' => 'bot.example']))->assertSessionHasErrors('security_answer');
        $payload = $this->challengePayload($user->email);
        session()->forget('recovery_challenge');
        $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_recovery_email_quota_applies_even_when_client_ip_changes(): void
    {
        $user = $this->user();
        for ($i = 1; $i <= 4; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$i]);
            $this->travel(61)->seconds();
            $this->recover($user->email)->assertSessionHas('status', __(AccountRecoveryController::RESET_SENT));
        }
        Notification::assertSentToTimes($user, ResetPassword::class, 3);
    }

    public function test_turnstile_checks_server_response_hostname_action_and_token_replay(): void
    {
        config(['security.recovery_verification' => 'turnstile', 'security.turnstile.site_key' => 'test-site', 'security.turnstile.secret_key' => 'test-secret']);
        $user = $this->user();
        // Use a mutable response holder so each request exercises actual server verification.
        $holder = new \ArrayObject(['response' => ['success' => false]]);
        \Illuminate\Support\Facades\Http::fake(fn () => \Illuminate\Support\Facades\Http::response($holder['response'], 200));
        foreach ([['success' => false], ['success' => true, 'hostname' => 'wrong.example', 'action' => 'password_reset'], ['success' => true, 'hostname' => parse_url(config('app.url'), PHP_URL_HOST), 'action' => 'wrong']] as $index => $response) {
            $holder['response'] = $response;
            $payload = $this->challengePayload($user->email);
            $payload['cf-turnstile-response'] = 'token-'.$index;
            $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        }
        Notification::assertNothingSent();
        $holder['response'] = ['success' => true, 'hostname' => parse_url(config('app.url'), PHP_URL_HOST), 'action' => 'password_reset'];
        $payload = $this->challengePayload($user->email); $payload['cf-turnstile-response'] = 'valid-token';
        $this->post('/forgot-password', $payload)->assertSessionHas('status', __(AccountRecoveryController::RESET_SENT));
        $payload = $this->challengePayload($user->email); $payload['cf-turnstile-response'] = 'valid-token';
        $this->post('/forgot-password', $payload)->assertSessionHasErrors('security_answer');
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_production_cannot_use_development_challenge(): void
    {
        $this->app['env'] = 'production';
        $this->get('/forgot-password')->assertStatus(503)->assertSee('安全驗證服務尚未就緒');
        Notification::assertNothingSent();
    }
}
