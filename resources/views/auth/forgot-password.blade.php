@extends('layouts.app')
@section('title', '忘記密碼')
@section('content')
<x-page-head title="找回你的登入方式" eyebrow="RESET YOUR PASSWORD" description="輸入註冊時的電子郵件，我們會提供密碼重設連結。" />
<section class="container section"><div class="login-panel"><h2>忘記密碼</h2>
@if(config('mail.default') === 'log')<p class="notice">目前為本機郵件測試模式，不會寄到真實信箱。測試郵件由站務人員於伺服器查看。</p>@endif
@include('components.server-errors')
<form method="POST" action="{{ route('password.email') }}" class="auth-form">@csrf
<label class="field"><span>電子郵件</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email"></label>
<button class="button teal full" type="submit">寄送密碼重設連結 <x-icon type="arrow-right" /></button></form>
<p class="auth-foot"><a href="{{ route('login') }}">返回會員登入</a></p>
</div></section>
@endsection
