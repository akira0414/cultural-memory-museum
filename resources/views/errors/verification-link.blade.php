@extends('layouts.app')
@section('title', '驗證連結無效或已過期')
@section('content')
<x-page-head title="請重新寄送驗證郵件" eyebrow="VERIFICATION LINK EXPIRED" description="此驗證連結無效或已過期。請使用註冊時的會員帳號登入，並重新寄送驗證郵件。" />
<section class="container section"><a class="button teal" href="{{ route('verification.notice') }}">前往電子郵件驗證 <x-icon type="arrow-right" /></a></section>
@endsection
