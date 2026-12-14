@extends('layouts.app')
@section('title', '檔案過大')
@section('content')<x-page-head title="檔案過大" eyebrow="FILE TOO LARGE" description="請選擇 100 MB 以內的檔案，並確認伺服器的上傳限制。" /><div class="container section"><a class="button teal" href="{{ route('upload') }}">返回上傳</a></div>@endsection
