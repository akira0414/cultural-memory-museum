@extends('layouts.app')
@section('title', __('auth.set_password'))
@section('content')
    <x-page-head title="{{ __('auth.password_heading') }}" eyebrow="A FRESH START" description="{{ __('auth.password_intro') }}" />
    <section class="container section">
        <div class="login-panel">
            <h2>{{ __('auth.set_password') }}</h2>@include('components.server-errors', [
                'inlineFields' => ['email', 'password', 'password_confirmation'],
            ])
            <form method="POST" action="{{ route('password.update') }}" class="auth-form" data-inline-validation>@csrf<input
                    type="hidden" name="token" value="{{ $token }}">
                <x-auth-field name="email" label="{{ __('auth.email') }}" type="email" :value="old('email', $email)" required maxlength="254" autocomplete="username" />
                <x-auth-field name="password" label="{{ __('auth.new_password') }}" type="password" required autocomplete="new-password" new-password />
                <x-auth-field name="password_confirmation" label="{{ __('auth.confirm_new_password') }}" type="password" required autocomplete="new-password" />
                <button class="button teal full" type="submit">{{ __('auth.update_password') }} <x-icon type="arrow-right" /></button>
            </form>
            <p class="auth-foot"><a href="{{ route('password.request') }}">{{ __('auth.resend_link') }}</a> · <a
                    href="{{ route('login') }}">{{ __('auth.back') }}</a></p>
        </div>
    </section>
@endsection
