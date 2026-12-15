@extends('layouts.app')
@section('title', __('請稍候再試'))
@section('content')
<x-page-head title="{{ __('操作次數較多，請稍候') }}" eyebrow="PLEASE WAIT" description="{{ __('為保護會員帳號，郵件寄送及登入操作設有次數限制。請稍候約一分鐘，再回到原頁面操作。') }}" />
<section class="container section"><a class="button teal" href="{{ auth()->check() ? route('verification.notice') : route('login') }}">{{ __('返回會員入口') }} <x-icon type="arrow-right" /></a></section>
@endsection
