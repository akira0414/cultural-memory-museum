@extends('layouts.app')
@section('title', __('忘記密碼'))
@section('content')
<x-page-head title="{{ __('找回你的登入方式') }}" eyebrow="RESET YOUR PASSWORD" description="{{ __('輸入註冊時的電子郵件，我們會提供密碼重設連結。') }}" />
<section class="container section"><div class="login-panel"><h2>{{ __('忘記密碼') }}</h2>
@if(config('mail.default') === 'log')<p class="notice">{{ __('目前為本機郵件測試模式，不會寄到真實信箱。測試郵件由站務人員於伺服器查看。') }}</p>@endif
@include('components.server-errors', ['inlineFields' => ['email', 'security_answer']])
<form method="POST" action="{{ route('password.email') }}" class="auth-form" data-inline-validation>@csrf
<x-auth-field name="email" label="{{ __('電子郵件') }}" type="email" :value="old('email')" required maxlength="254" autocomplete="email" />
<div class="recovery-verification"><div class="verification-heading"><x-icon type="check" /><strong>{{ __('安全驗證') }}</strong></div><input type="hidden" name="challenge_nonce" value="{{ $challenge['nonce'] }}">
<div class="recovery-honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
@if($challenge['mode'] === 'turnstile')<div class="cf-turnstile" data-sitekey="{{ $challenge['site_key'] }}" data-action="password_reset" data-language="{{ app()->getLocale() === 'zh_TW' ? 'zh-tw' : app()->getLocale() }}" data-size="flexible"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@else<x-auth-field name="security_answer" label="請計算 {{ $challenge['question'] }} = ?" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" required autocomplete="off" aria-describedby="verification-help" /><small id="verification-help">{{ __('本機測試使用一次性計算題；正式網站需設定 Cloudflare Turnstile。驗證有效 5 分鐘。') }}</small>@endif
<a class="verification-refresh" href="{{ route('password.request') }}">{{ __('更新驗證') }}</a></div>
<button class="button teal full" type="submit" data-recovery-submit data-cooldown-until="{{ session('recovery_retry_at', 0) }}"><span data-recovery-label>{{ __('寄送密碼重設連結') }}</span> <x-icon type="arrow-right" /></button><p class="recovery-hint">{{ __('每次申請需重新驗證，同一信箱每小時最多申請 3 次。') }}</p></form>
<p class="auth-foot"><a href="{{ route('login') }}">{{ __('返回會員登入') }}</a></p>
</div></section>
@endsection
