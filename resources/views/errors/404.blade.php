@extends('layouts.app')
@section('title', __('找不到這份記憶'))
@section('content')
<x-page-head title="{{ __('找不到這份記憶') }}" eyebrow="PAGE NOT FOUND" description="{{ __('這個館藏或頁面目前不存在，請返回館藏繼續探索。') }}" /><div class="container section"><a class="button teal" href="{{ route('collections.index') }}">{{ __('返回全部館藏') }} <x-icon type="arrow-up-right" /></a></div>
@endsection
