@extends('layouts.app')
@section('title', __('errors.file_too_large'))
@section('content')<x-page-head title="{{ __('errors.file_too_large') }}" eyebrow="FILE TOO LARGE" description="{{ __('errors.file_too_large_description') }}" /><div class="container section"><a class="button teal" href="{{ route('upload') }}">{{ __('errors.upload') }}</a></div>@endsection
