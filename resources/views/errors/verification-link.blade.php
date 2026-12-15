@extends('layouts.app')
@section('title', __('驗證連結無效或已過期'))
@section('content')
<x-page-head title="{{ __('請重新寄送驗證郵件') }}" eyebrow="VERIFICATION LINK EXPIRED" description="{{ __('此驗證連結無效或已過期。請使用註冊時的會員帳號登入，並重新寄送驗證郵件。') }}" />
<section class="container section"><a class="button teal" href="{{ route('verification.notice') }}">{{ __('前往電子郵件驗證') }} <x-icon type="arrow-right" /></a></section>
@endsection
