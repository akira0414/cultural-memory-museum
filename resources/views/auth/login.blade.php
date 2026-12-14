@extends('layouts.app')
@section('title', '會員登入')
@section('content')
<x-page-head title="登入，接續你的故事" eyebrow="MEMBER ACCESS / 01" description="登入後即可上傳資料、整理草稿並查看投稿進度。" />
<section class="container section"><div class="login-panel archive-login"><div class="catalog-index"><span>READER ACCOUNT</span><span>會員入口</span></div><h2>會員登入</h2>@include('components.server-errors')
<form method="POST" action="{{ route('login.store') }}" class="auth-form">@csrf
<label class="field"><span>電子郵件</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="username"></label>
<label class="field"><span>密碼</span><input type="password" name="password" required autocomplete="current-password"></label>
<div class="auth-recovery"><a href="{{ route('password.request') }}">忘記密碼？</a></div>
<button class="button teal full" type="submit">登入 <x-icon type="arrow-right" /></button>
</form>
<p class="auth-foot auth-register">還沒有帳號？ <a href="{{ route('register') }}">註冊會員</a></p>
<a class="text-link auth-explore" href="{{ route('collections.index') }}">免登入探索館藏 <x-icon type="arrow-right" /></a>
</div></section>
@endsection
