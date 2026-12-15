@extends('layouts.app')
@section('title', __('about.title'))
@section('content')
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="{{ route('home') }}">{{ __('common.home') }}</a><span>/</span><span>{{ __('about.title') }}</span></div><div class="eyebrow">ABOUT THE MUSEUM</div><h1>{{ __('about.title') }}</h1><p>{{ __('common.tagline') }}</p></div></div><article class="container about-body"><div class="eyebrow">A MUSEUM BUILT TOGETHER</div><h2>{{ __('about.mission') }}</h2><p>{{ __('about.introduction') }}</p><h2>{{ __('about.stories') }}</h2><p>{{ __('about.design') }}</p><h2>{{ __('about.technology') }}</h2><p>{{ __('about.materials') }}</p><div class="notice">{{ __('about.readiness') }}</div><a class="button teal" href="{{ route('collections.index') }}">{{ __('about.explore') }} <x-icon type="arrow-up-right" /></a></article>
@endsection
