@extends('layouts.base')
@php
    $prefix = \Illuminate\Support\Str::before(Route::currentRouteName(), '.');
    $role = ['hr' => 'hr_admin', 'sv' => 'supervisor', 'in' => 'intern', 'ex' => 'executive'][$prefix] ?? 'intern';
@endphp
@section('body')
<div class="app">
    @include('partials.sidebar', ['role' => $role])
    <div class="scrim" id="scrim"></div>
    <div class="main">
        @include('partials.topbar', ['role' => $role])
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<x-decision-modal />
@endsection
