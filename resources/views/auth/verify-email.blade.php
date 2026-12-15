@extends('layouts.app')
@section('title', __('auth.verify_email'))
@section('content')
<x-page-head title="{{ __('auth.verification_heading') }}" eyebrow="VERIFY YOUR EMAIL" description="{{ __('auth.verification_intro') }}" />
<section class="container section"><div class="login-panel"><h2>{{ __('auth.verify_email') }}</h2>
<p>{{ __('auth.check_inbox') }} <strong class="email-address">{{ auth()->user()->email }}</strong> {{ __('auth.verification_instructions') }}</p>
<p>{{ __('auth.spam_hint') }}</p>
@if(config('mail.default') === 'log')<p class="notice">{{ __('auth.mail_log') }}</p>@endif
@include('components.server-errors')
<form method="POST" action="{{ route('verification.send') }}" class="auth-form">@csrf<button class="button teal full" type="submit">{{ __('auth.resend_verification') }} <x-icon type="arrow-right" /></button></form>
<p class="auth-foot"><a href="{{ route('member') }}">{{ __('auth.dashboard') }}</a> · <a href="{{ route('collections.index') }}">{{ __('auth.browse_first') }}</a></p>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="text-link" type="submit">{{ __('auth.switch_account') }}</button></form>
</div></section>
@endsection

