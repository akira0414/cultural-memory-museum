@extends('layouts.app')
@section('title', __('errors.invalid'))
@section('content')
<x-page-head title="{{ __('errors.invalid') }}" eyebrow="PLEASE CHECK YOUR INPUT" description="{{ __('errors.invalid_description') }}" /><div class="container section"><a class="button teal" href="{{ route('collections.index') }}">{{ __('errors.clear') }} <x-icon type="arrow-right" /></a>@auth<a class="button outline" href="{{ route('member') }}">{{ __('errors.submissions') }}</a>@endauth</div>
@endsection
