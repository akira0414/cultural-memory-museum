@extends('layouts.app')
@section('title', __('驗證電子郵件'))
@section('content')
<x-page-head title="{{ __('只差一步，開始分享') }}" eyebrow="VERIFY YOUR EMAIL" description="{{ __('請完成電子郵件驗證，再上傳資料或送交審核。') }}" />
<section class="container section"><div class="login-panel"><h2>{{ __('驗證電子郵件') }}</h2>
<p>{{ __('請查看') }} <strong class="email-address">{{ auth()->user()->email }}</strong> {{ __('的驗證郵件，並點選郵件中的連結。連結有效期限為 60 分鐘。') }}</p>
<p>{{ __('沒有收到？請檢查垃圾郵件，或重新寄送。每 60 秒可重新寄送一次。') }}</p>
@if(config('mail.default') === 'log')<p class="notice">{{ __('目前為本機郵件測試模式，郵件會記錄於伺服器，不會寄到真實信箱。站務人員可依建置說明取得測試連結。') }}</p>@endif
@include('components.server-errors')
<form method="POST" action="{{ route('verification.send') }}" class="auth-form">@csrf<button class="button teal full" type="submit">{{ __('重新寄送驗證郵件') }} <x-icon type="arrow-right" /></button></form>
<p class="auth-foot"><a href="{{ route('member') }}">{{ __('前往會員中心') }}</a> · <a href="{{ route('collections.index') }}">{{ __('先探索公開館藏') }}</a></p>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="text-link" type="submit">{{ __('登出並切換帳號') }}</button></form>
</div></section>
@endsection

