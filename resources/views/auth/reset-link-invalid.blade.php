@extends('layouts.app')
@section('title', __('auth.invalid_link'))
@section('content')
<x-page-head title="{{ __('auth.request_new_link') }}" eyebrow="LINK EXPIRED" description="{{ __('auth.invalid_link_description') }}" />
<section class="container section"><div class="login-panel"><h2>{{ __('auth.invalid_link') }}</h2><p>{{ __('auth.link_expiry') }}</p><a class="button teal full" href="{{ route('password.request') }}">{{ __('auth.retry_reset') }} <x-icon type="arrow-right" /></a><p class="auth-foot"><a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a></p></div></section>
@endsection
