@extends('layouts.app')
@section('title', __('errors.expired'))
@section('content')
<x-page-head title="{{ __('errors.expired') }}" eyebrow="PLEASE TRY AGAIN" description="{{ __('errors.expired_description') }}" /><div class="container section"><a class="button teal" href="{{ route('login') }}">{{ __('errors.login') }} <x-icon type="arrow-right" /></a></div>
@endsection
