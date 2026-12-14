@extends('layouts.app')
@section('title', '註冊會員')
@section('content')
<x-page-head title="加入，共同保存記憶" eyebrow="BECOME A CONTRIBUTOR" description="建立帳號並驗證電子郵件後，即可整理草稿、上傳資料並送交審核。" />
<section class="container section"><div class="login-panel"><h2>註冊會員</h2>@include('components.server-errors')<form method="POST" action="{{ route('register.store') }}" class="auth-form">@csrf<label class="field"><span>公開顯示名稱</span><input name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="nickname"><small>此名稱會顯示於你公開的館藏資料中。</small></label><label class="field"><span>電子郵件</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email"></label><label class="field"><span>密碼</span><input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"><small>至少 12 字，包含英文字母與數字；最多 72 位元組。</small></label><label class="field"><span>再次輸入密碼</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="button teal full" type="submit">建立會員帳號 <x-icon type="arrow-right" /></button></form><p class="auth-foot">已有帳號？<a href="{{ route('login') }}">登入會員</a></p></div></section>
@endsection

