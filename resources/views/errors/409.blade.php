@extends('layouts.app')
@section('title', __('errors.conflict'))
@section('content')
<x-page-head title="{{ __('errors.conflict') }}" eyebrow="PLEASE REFRESH" description="{{ __('errors.conflict_description') }}" /><div class="container section"><a class="button teal" href="{{ route('member') }}">{{ __('errors.submissions') }}</a></div>
@endsection
