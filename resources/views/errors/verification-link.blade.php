@extends('layouts.app')
@section('title', __('errors.invalid_link'))
@section('content')
<x-page-head title="{{ __('errors.resend') }}" eyebrow="VERIFICATION LINK EXPIRED" description="{{ __('errors.invalid_link_description') }}" />
<section class="container section"><a class="button teal" href="{{ route('verification.notice') }}">{{ __('errors.verify') }} <x-icon type="arrow-right" /></a></section>
@endsection
