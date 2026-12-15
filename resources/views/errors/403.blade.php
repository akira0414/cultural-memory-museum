@extends('layouts.app')
@section('title', __('errors.forbidden'))
@section('content')
<x-page-head title="{{ __('errors.forbidden') }}" eyebrow="ACCESS RESTRICTED" description="{{ __('errors.forbidden_description') }}" /><div class="container section"><a class="button teal" href="{{ route('member') }}">{{ __('errors.submissions') }}</a></div>
@endsection
