@props(['title', 'eyebrow', 'description'])
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="{{ route('home') }}">{{ __('common.home') }}</a><span>/</span><span>{{ $title }}</span></div><div class="eyebrow">{{ $eyebrow }}</div><h1>{{ $title }}</h1><p>{{ $description }}</p></div></div>
