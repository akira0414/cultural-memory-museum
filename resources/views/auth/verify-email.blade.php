@extends('layouts.app')
@section('title', '驗證電子郵件')
@section('content')
<x-page-head title="只差一步，開始分享" eyebrow="VERIFY YOUR EMAIL" description="請完成電子郵件驗證，再上傳資料或送交審核。" />
<section class="container section"><div class="login-panel"><h2>驗證電子郵件</h2>
<p>請查看 <strong class="email-address">{{ auth()->user()->email }}</strong> 的驗證郵件，並點選郵件中的連結。連結有效期限為 60 分鐘。</p>
<p>沒有收到？請檢查垃圾郵件，或重新寄送。每 60 秒可重新寄送一次。</p>
@if(config('mail.default') === 'log')<p class="notice">目前為本機郵件測試模式，郵件會記錄於伺服器，不會寄到真實信箱。站務人員可依建置說明取得測試連結。</p>@endif
@include('components.server-errors')
<form method="POST" action="{{ route('verification.send') }}" class="auth-form">@csrf<button class="button teal full" type="submit">重新寄送驗證郵件 <x-icon type="arrow-right" /></button></form>
<p class="auth-foot"><a href="{{ route('member') }}">前往會員中心</a> · <a href="{{ route('collections.index') }}">先探索公開館藏</a></p>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="text-link" type="submit">登出並切換帳號</button></form>
</div></section>
@endsection

