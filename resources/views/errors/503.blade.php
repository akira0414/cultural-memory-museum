@extends('layouts.app')
@section('title', __('errors.unavailable'))
@section('content')
<x-page-head title="{{ __('errors.unavailable') }}" eyebrow="PLEASE TRY LATER" description="{{ __('errors.unavailable_description') }}" /><section class="container section"><a class="button teal" href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a></section>
@endsection
