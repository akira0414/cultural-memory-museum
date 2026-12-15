@extends('layouts.app')
@section('title', __('會員登入'))
@section('content')
<x-page-head title="{{ __('登入，接續你的故事') }}" eyebrow="MEMBER ACCESS / 01" description="{{ __('登入後即可上傳資料、整理草稿並查看投稿進度。') }}" />
<section class="container section"><div class="login-panel archive-login"><div class="catalog-index"><span>READER ACCOUNT</span><span>{{ __('會員入口') }}</span></div><h2>{{ __('會員登入') }}</h2>@include('components.server-errors', ['inlineFields' => ['email', 'password']])
<form method="POST" action="{{ route('login.store') }}" class="auth-form" data-inline-validation>@csrf
<x-auth-field name="email" label="{{ __('電子郵件') }}" type="email" :value="old('email')" required maxlength="254" autocomplete="username" />
<x-auth-field name="password" label="{{ __('密碼') }}" type="password" required autocomplete="current-password" />
<div class="auth-recovery"><a href="{{ route('password.request') }}">{{ __('忘記密碼？') }}</a></div>
<button class="button teal full" type="submit">{{ __('登入') }} <x-icon type="arrow-right" /></button>
</form>
<p class="auth-foot auth-register">{{ __('還沒有帳號？') }} <a href="{{ route('register') }}">{{ __('註冊會員') }}</a></p>
<a class="text-link auth-explore" href="{{ route('collections.index') }}">{{ __('免登入探索館藏') }} <x-icon type="arrow-right" /></a>
</div></section>
@endsection
