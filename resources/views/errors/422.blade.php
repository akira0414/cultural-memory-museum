@extends('layouts.app')
@section('title', '請確認資料與條件')
@section('content')
<x-page-head title="請確認資料與條件" eyebrow="PLEASE CHECK YOUR INPUT" description="輸入格式或目前資料狀態不符合要求。搜尋時請確認年代範圍；審核時請確認檔案與授權。" /><div class="container section"><a class="button teal" href="{{ route('collections.index') }}">清除條件，返回館藏 <x-icon type="arrow-right" /></a>@auth<a class="button outline" href="{{ route('member') }}">返回我的投稿</a>@endauth</div>
@endsection
