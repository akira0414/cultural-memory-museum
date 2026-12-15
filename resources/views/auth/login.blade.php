@extends('layouts.app')
@section('title', __('auth.login_title'))
@section('content')
<x-page-head title="{{ __('auth.login_heading') }}" eyebrow="MEMBER ACCESS / 01" description="{{ __('auth.login_intro') }}" />
<section class="container section"><div class="login-panel archive-login"><div class="catalog-index"><span>READER ACCOUNT</span><span>{{ __('auth.member_access') }}</span></div><h2>{{ __('auth.login_title') }}</h2>@include('components.server-errors', ['inlineFields' => ['email', 'password']])
<form method="POST" action="{{ route('login.store') }}" class="auth-form" data-inline-validation>@csrf
<x-auth-field name="email" label="{{ __('auth.email') }}" type="email" :value="old('email')" required maxlength="254" autocomplete="username" />
<x-auth-field name="password" label="{{ __('auth.password') }}" type="password" required autocomplete="current-password" />
<div class="auth-recovery"><a href="{{ route('password.request') }}">{{ __('auth.forgot_link') }}</a></div>
<button class="button teal full" type="submit">{{ __('common.login') }} <x-icon type="arrow-right" /></button>
</form>
<p class="auth-foot auth-register">{{ __('auth.new_member') }} <a href="{{ route('register') }}">{{ __('auth.register') }}</a></p>
<a class="text-link auth-explore" href="{{ route('collections.index') }}">{{ __('auth.guest_access') }} <x-icon type="arrow-right" /></a>
</div></section>
@endsection
