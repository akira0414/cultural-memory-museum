@extends('layouts.app')
@section('title', '忘記密碼')
@section('content')
<x-page-head title="找回你的登入方式" eyebrow="RESET YOUR PASSWORD" description="輸入註冊時的電子郵件，我們會提供密碼重設連結。" />
<section class="container section"><div class="login-panel"><h2>忘記密碼</h2>
@if(config('mail.default') === 'log')<p class="notice">目前為本機郵件測試模式，不會寄到真實信箱。測試郵件由站務人員於伺服器查看。</p>@endif
@include('components.server-errors')
<form method="POST" action="{{ route('password.email') }}" class="auth-form">@csrf
<label class="field"><span>電子郵件</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email"></label>
<div class="recovery-verification"><div class="verification-heading"><x-icon type="check" /><strong>安全驗證</strong></div><input type="hidden" name="challenge_nonce" value="{{ $challenge['nonce'] }}">
<div class="recovery-honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
@if($challenge['mode'] === 'turnstile')<div class="cf-turnstile" data-sitekey="{{ $challenge['site_key'] }}" data-action="password_reset" data-language="zh-tw" data-size="flexible"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@else<label class="field"><span>請計算 {{ $challenge['question'] }} = ?</span><input name="security_answer" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" required autocomplete="off" aria-describedby="verification-help"></label><small id="verification-help">本機測試使用一次性計算題；正式網站需設定 Cloudflare Turnstile。驗證有效 5 分鐘。</small>@endif
<a class="verification-refresh" href="{{ route('password.request') }}">更新驗證</a></div>
<button class="button teal full" type="submit" data-recovery-submit data-cooldown-until="{{ session('recovery_retry_at', 0) }}"><span data-recovery-label>寄送密碼重設連結</span> <x-icon type="arrow-right" /></button><p class="recovery-hint">每次申請需重新驗證，同一信箱每小時最多申請 3 次。</p></form>
<p class="auth-foot"><a href="{{ route('login') }}">返回會員登入</a></p>
</div></section>
@endsection
