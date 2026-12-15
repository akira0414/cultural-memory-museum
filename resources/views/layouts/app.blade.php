<!doctype html>
<html lang="{{ app()->getLocale() === 'zh_TW' ? 'zh-Hant' : app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ece9e0"><title>@yield('title', __('common.title'))｜{{ __('common.museum') }}</title>
<link rel="stylesheet" href="{{ asset('style.css') }}"><link rel="stylesheet" href="{{ asset('reference-ui.css') }}"><link rel="stylesheet" href="{{ asset('ui-polish.css') }}?v={{ filemtime(public_path('ui-polish.css')) }}">
<link rel="stylesheet" href="{{ asset('member.css') }}"><link rel="stylesheet" href="{{ asset('archival.css') }}?v={{ filemtime(public_path('archival.css')) }}"><link rel="stylesheet" href="{{ asset('paper.css') }}?v={{ filemtime(public_path('paper.css')) }}"></head>
<body data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
<a class="skip" href="#main">{{ __('common.skip') }}</a>
@include('layouts.header')
<main id="main" tabindex="-1">@if (session('status'))<div class="container notice" role="status">{{ session('status') }}</div>@endif @yield('content')</main>

@include('layouts.footer')

<dialog id="lightbox" class="lightbox"><button class="close-modal" data-close aria-label="{{ __('common.close_image') }}"><x-icon type="close" /></button><img alt="{{ __('common.enlarged_image') }}"><p></p></dialog>
<dialog id="help-dialog" class="modal"><button class="close-modal" data-close aria-label="{{ __('common.close_guide') }}"><x-icon type="close" /></button><div class="eyebrow">A LITTLE GUIDE</div><h2>{{ __('common.guide_title') }}</h2><ol class="help-list"><li>{{ __('common.guide_browse') }}</li><li>{{ __('common.guide_register') }}</li><li>{{ __('common.guide_upload') }}</li><li>{{ __('common.guide_review') }}</li></ol><p class="notice">{{ __('common.guide_rights') }}</p></dialog>
<div id="toast" role="status" aria-live="polite"></div>
@foreach (['check', 'arrow-right', 'close', 'menu'] as $icon)<template id="icon-{{ $icon }}"><x-icon :type="$icon" /></template>@endforeach
@php($messages = collect(config('client_messages'))->mapWithKeys(fn ($key) => [$key => __($key)]))
<script id="messages" type="application/json">@json($messages)</script>
<script src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}" defer></script>
</body></html>


