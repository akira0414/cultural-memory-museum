@extends('layouts.app')
@section('title', __('auth.register'))
@section('content')
    <x-page-head title="{{ __('auth.register_heading') }}" eyebrow="BECOME A CONTRIBUTOR" description="{{ __('auth.register_intro') }}" />
    <section class="container section">
        <div class="login-panel">
            <h2>{{ __('auth.register') }}</h2>@include('components.server-errors', [
                'inlineFields' => ['name', 'email', 'password', 'password_confirmation'],
            ])<form method="POST" action="{{ route('register.store') }}"
                class="auth-form" data-inline-validation>@csrf<x-auth-field name="name" label="{{ __('auth.display_name') }}" :value="old('name')" required maxlength="80" autocomplete="nickname" help="{{ __('auth.display_name_help') }}" />
                <x-auth-field name="email" label="{{ __('auth.email') }}" type="email" :value="old('email')" required maxlength="254" autocomplete="email" />
                <x-auth-field name="password" label="{{ __('auth.password') }}" type="password" required maxlength="72" autocomplete="new-password" new-password />
                <x-auth-field name="password_confirmation" label="{{ __('auth.confirm_password') }}" type="password" required autocomplete="new-password" />
                <button class="button teal full" type="submit">{{ __('auth.create_account') }} <x-icon type="arrow-right" /></button>
            </form>
            <p class="auth-foot">{{ __('auth.existing_member') }}<a href="{{ route('login') }}">{{ __('auth.sign_in') }}</a></p>
        </div>
    </section>
@endsection
