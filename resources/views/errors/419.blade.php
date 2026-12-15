@extends('layouts.app')
@section('title', __('頁面已過期'))
@section('content')
<x-page-head title="{{ __('頁面已過期') }}" eyebrow="PLEASE TRY AGAIN" description="{{ __('這個頁面的確認已過期，請重新登入後再試。尚未送出的檔案需要重新選取。') }}" /><div class="container section"><a class="button teal" href="{{ route('login') }}">{{ __('重新登入') }} <x-icon type="arrow-right" /></a></div>
@endsection
