@extends('layouts.app')
@section('title', __('服務暫時無法使用'))
@section('content')
<x-page-head title="{{ __('服務暫時無法使用') }}" eyebrow="PLEASE TRY LATER" description="{{ __('安全驗證服務尚未就緒，請稍後再試，或聯絡站務人員協助。') }}" /><section class="container section"><a class="button teal" href="{{ route('login') }}">{{ __('返回會員登入') }}</a></section>
@endsection
