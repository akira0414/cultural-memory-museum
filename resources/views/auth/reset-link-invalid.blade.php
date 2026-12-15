@extends('layouts.app')
@section('title', __('重設連結已失效'))
@section('content')
<x-page-head title="{{ __('請重新申請重設連結') }}" eyebrow="LINK EXPIRED" description="{{ __('此連結無效、已使用或已超過 60 分鐘。你的密碼尚未因此變更。') }}" />
<section class="container section"><div class="login-panel"><h2>{{ __('重設連結已失效') }}</h2><p>{{ __('為保護帳號，重設連結有使用期限，且只能成功使用一次。') }}</p><a class="button teal full" href="{{ route('password.request') }}">{{ __('重新申請密碼重設') }} <x-icon type="arrow-right" /></a><p class="auth-foot"><a href="{{ route('login') }}">{{ __('返回會員登入') }}</a></p></div></section>
@endsection
