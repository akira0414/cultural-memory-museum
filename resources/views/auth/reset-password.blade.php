@extends('layouts.app')
@section('title', '設定新密碼')
@section('content')
<x-page-head title="設定新的登入密碼" eyebrow="A FRESH START" description="更新密碼後，請重新登入會員帳號。" />
<section class="container section"><div class="login-panel"><h2>設定新密碼</h2>@include('components.server-errors')
<form method="POST" action="{{ route('password.update') }}" class="auth-form">@csrf<input type="hidden" name="token" value="{{ $token }}">
<label class="field"><span>電子郵件</span><input type="email" name="email" value="{{ old('email', $email) }}" required maxlength="254" autocomplete="username"></label>
<label class="field"><span>新密碼</span><input type="password" name="password" required minlength="12" autocomplete="new-password" aria-describedby="password-help"><small id="password-help">至少 12 字，包含英文字母與數字；最多 72 位元組。</small></label>
<label class="field"><span>再次輸入新密碼</span><input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
<button class="button teal full" type="submit">更新密碼 <x-icon type="arrow-right" /></button></form>
<p class="auth-foot"><a href="{{ route('password.request') }}">重新申請重設連結</a> · <a href="{{ route('login') }}">返回登入</a></p>
</div></section>
@endsection
