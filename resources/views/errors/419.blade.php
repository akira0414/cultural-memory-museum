@extends('layouts.app')
@section('title', '頁面已過期')
@section('content')
<x-page-head title="頁面已過期" eyebrow="PLEASE TRY AGAIN" description="這個頁面的確認已過期，請重新登入後再試。尚未送出的檔案需要重新選取。" /><div class="container section"><a class="button teal" href="{{ route('login') }}">重新登入 <x-icon type="arrow-right" /></a></div>
@endsection
