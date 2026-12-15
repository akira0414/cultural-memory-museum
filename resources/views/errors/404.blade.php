@extends('layouts.app')
@section('title', __('errors.not_found'))
@section('content')
<x-page-head title="{{ __('errors.not_found') }}" eyebrow="PAGE NOT FOUND" description="{{ __('errors.not_found_description') }}" /><div class="container section"><a class="button teal" href="{{ route('collections.index') }}">{{ __('errors.collections') }} <x-icon type="arrow-up-right" /></a></div>
@endsection
