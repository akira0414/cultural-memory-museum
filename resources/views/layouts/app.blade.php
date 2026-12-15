<!doctype html>
<html lang="{{ app()->getLocale() === 'zh_TW' ? 'zh-Hant' : app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ece9e0"><title>@yield('title', __('讓記憶，在這裡相遇'))｜{{ __('線上文化博物館') }}</title>
<link rel="stylesheet" href="{{ asset('style.css') }}"><link rel="stylesheet" href="{{ asset('reference-ui.css') }}"><link rel="stylesheet" href="{{ asset('ui-polish.css') }}?v={{ filemtime(public_path('ui-polish.css')) }}">
<link rel="stylesheet" href="{{ asset('member.css') }}"><link rel="stylesheet" href="{{ asset('archival.css') }}?v={{ filemtime(public_path('archival.css')) }}"><link rel="stylesheet" href="{{ asset('paper.css') }}?v={{ filemtime(public_path('paper.css')) }}"></head>
<body data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
<a class="skip" href="#main">{{ __('跳至主要內容') }}</a>
@include('layouts.header')
<main id="main" tabindex="-1">@if (session('status'))<div class="container notice" role="status">{{ session('status') }}</div>@endif @yield('content')</main>

@include('layouts.footer')

<dialog id="lightbox" class="lightbox"><button class="close-modal" data-close aria-label="{{ __('關閉放大圖片') }}"><x-icon type="close" /></button><img alt="{{ __('館藏圖片放大預覽') }}"><p></p></dialog>
<dialog id="help-dialog" class="modal"><button class="close-modal" data-close aria-label="{{ __('關閉使用說明') }}"><x-icon type="close" /></button><div class="eyebrow">A LITTLE GUIDE</div><h2>{{ __('一起收藏生活的記憶') }}</h2><ol class="help-list"><li>{{ __('不必登入，即可搜尋與瀏覽公開示範館藏。') }}</li><li>{{ __('註冊並登入會員後，點選「分享你的記憶」。') }}</li><li>{{ __('選取本機檔案，填寫名稱、類型、授權及備註。') }}</li><li>{{ __('可存為草稿或送交審核；審核通過後才公開。') }}</li></ol><p class="notice">{{ __('正式版應由提供者確認著作權、個資同意及公開範圍，再由管理者審核發布。') }}</p></dialog>
<div id="toast" role="status" aria-live="polite"></div>
@foreach (['check', 'arrow-right', 'close', 'menu'] as $icon)<template id="icon-{{ $icon }}"><x-icon :type="$icon" /></template>@endforeach
@php($messages = collect(config('client_messages'))->mapWithKeys(fn ($key) => [$key => __($key)]))
<script id="messages" type="application/json">@json($messages)</script>
<script src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}" defer></script>
</body></html>


