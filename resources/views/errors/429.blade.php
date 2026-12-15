@extends('layouts.app')
@section('title', __('errors.retry'))
@section('content')
<x-page-head title="{{ __('errors.rate_limit') }}" eyebrow="PLEASE WAIT" description="{{ __('errors.rate_limit_description') }}" />
<section class="container section"><a class="button teal" href="{{ auth()->check() ? route('verification.notice') : route('login') }}">{{ __('errors.account') }} <x-icon type="arrow-right" /></a></section>
@endsection
