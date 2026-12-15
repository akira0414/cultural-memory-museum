@extends('layouts.app')
@section('title', __('無法執行此操作'))
@section('content')
<x-page-head title="{{ __('無法執行此操作') }}" eyebrow="ACCESS RESTRICTED" description="{{ __('你沒有這份資料的編輯或審核權限，或投稿已進入審核／公開階段。') }}" /><div class="container section"><a class="button teal" href="{{ route('member') }}">{{ __('返回我的投稿') }}</a></div>
@endsection
