@extends('layouts.app')
@section('title', __('註冊會員'))
@section('content')
    <x-page-head title="{{ __('加入，共同保存記憶') }}" eyebrow="BECOME A CONTRIBUTOR" description="{{ __('建立帳號並驗證電子郵件後，即可整理草稿、上傳資料並送交審核。') }}" />
    <section class="container section">
        <div class="login-panel">
            <h2>{{ __('註冊會員') }}</h2>@include('components.server-errors', [
                'inlineFields' => ['name', 'email', 'password', 'password_confirmation'],
            ])<form method="POST" action="{{ route('register.store') }}"
                class="auth-form" data-inline-validation>@csrf<x-auth-field name="name" label="{{ __('公開顯示名稱') }}" :value="old('name')" required maxlength="80" autocomplete="nickname" help="{{ __('此名稱會顯示於你公開的館藏資料中。') }}" />
                <x-auth-field name="email" label="{{ __('電子郵件') }}" type="email" :value="old('email')" required maxlength="254" autocomplete="email" />
                <x-auth-field name="password" label="{{ __('密碼') }}" type="password" required maxlength="72" autocomplete="new-password" new-password />
                <x-auth-field name="password_confirmation" label="{{ __('再次輸入密碼') }}" type="password" required autocomplete="new-password" />
                <button class="button teal full" type="submit">{{ __('建立會員帳號') }} <x-icon type="arrow-right" /></button>
            </form>
            <p class="auth-foot">{{ __('已有帳號？') }}<a href="{{ route('login') }}">{{ __('登入會員') }}</a></p>
        </div>
    </section>
@endsection
