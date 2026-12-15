@extends('layouts.app')
@section('title', __('請確認資料與條件'))
@section('content')
<x-page-head title="{{ __('請確認資料與條件') }}" eyebrow="PLEASE CHECK YOUR INPUT" description="{{ __('輸入格式或目前資料狀態不符合要求。搜尋時請確認年代範圍；審核時請確認檔案與授權。') }}" /><div class="container section"><a class="button teal" href="{{ route('collections.index') }}">{{ __('清除條件，返回館藏') }} <x-icon type="arrow-right" /></a>@auth<a class="button outline" href="{{ route('member') }}">{{ __('返回我的投稿') }}</a>@endauth</div>
@endsection
