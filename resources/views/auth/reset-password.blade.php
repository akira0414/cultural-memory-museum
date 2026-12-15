@extends('layouts.app')
@section('title', __('設定新密碼'))
@section('content')
    <x-page-head title="{{ __('設定新的登入密碼') }}" eyebrow="A FRESH START" description="{{ __('更新密碼後，請重新登入會員帳號。') }}" />
    <section class="container section">
        <div class="login-panel">
            <h2>{{ __('設定新密碼') }}</h2>@include('components.server-errors', [
                'inlineFields' => ['email', 'password', 'password_confirmation'],
            ])
            <form method="POST" action="{{ route('password.update') }}" class="auth-form" data-inline-validation>@csrf<input
                    type="hidden" name="token" value="{{ $token }}">
                <x-auth-field name="email" label="{{ __('電子郵件') }}" type="email" :value="old('email', $email)" required maxlength="254" autocomplete="username" />
                <x-auth-field name="password" label="{{ __('新密碼') }}" type="password" required autocomplete="new-password" new-password />
                <x-auth-field name="password_confirmation" label="{{ __('再次輸入新密碼') }}" type="password" required autocomplete="new-password" />
                <button class="button teal full" type="submit">{{ __('更新密碼') }} <x-icon type="arrow-right" /></button>
            </form>
            <p class="auth-foot"><a href="{{ route('password.request') }}">{{ __('重新申請重設連結') }}</a> · <a
                    href="{{ route('login') }}">{{ __('返回登入') }}</a></p>
        </div>
    </section>
@endsection
