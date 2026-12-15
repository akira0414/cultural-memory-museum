@extends('layouts.app')
@section('title', __('auth.forgot_password'))
@section('content')
<x-page-head title="{{ __('auth.recovery_title') }}" eyebrow="RESET YOUR PASSWORD" description="{{ __('auth.recovery_intro') }}" />
<section class="container section"><div class="login-panel"><h2>{{ __('auth.forgot_password') }}</h2>
@if(config('mail.default') === 'log')<p class="notice">{{ __('auth.local_mail') }}</p>@endif
@include('components.server-errors', ['inlineFields' => ['email', 'security_answer']])
<form method="POST" action="{{ route('password.email') }}" class="auth-form" data-inline-validation>@csrf
<x-auth-field name="email" label="{{ __('auth.email') }}" type="email" :value="old('email')" required maxlength="254" autocomplete="email" />
<div class="recovery-verification"><div class="verification-heading"><x-icon type="check" /><strong>{{ __('auth.security_check') }}</strong></div><input type="hidden" name="challenge_nonce" value="{{ $challenge['nonce'] }}">
<div class="recovery-honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
@if($challenge['mode'] === 'turnstile')<div class="cf-turnstile" data-sitekey="{{ $challenge['site_key'] }}" data-action="password_reset" data-language="{{ app()->getLocale() === 'zh_TW' ? 'zh-tw' : app()->getLocale() }}" data-size="flexible"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@else<x-auth-field name="security_answer" label="{{ __('auth.calculate') }} {{ $challenge['question'] }} = ?" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" required autocomplete="off" aria-describedby="verification-help" /><small id="verification-help">{{ __('auth.challenge_help') }}</small>@endif
<a class="verification-refresh" href="{{ route('password.request') }}">{{ __('auth.refresh_challenge') }}</a></div>
<button class="button teal full" type="submit" data-recovery-submit data-cooldown-until="{{ session('recovery_retry_at', 0) }}"><span data-recovery-label>{{ __('auth.send_reset_link') }}</span> <x-icon type="arrow-right" /></button><p class="recovery-hint">{{ __('auth.recovery_limit') }}</p></form>
<p class="auth-foot"><a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a></p>
</div></section>
@endsection
