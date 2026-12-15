@extends('layouts.app')
@section('title', __('資料狀態已變更'))
@section('content')
<x-page-head title="{{ __('資料狀態已變更') }}" eyebrow="PLEASE REFRESH" description="{{ __('這份投稿已被更新或審核，請重新整理後再操作。') }}" /><div class="container section"><a class="button teal" href="{{ route('member') }}">{{ __('返回我的投稿') }}</a></div>
@endsection
