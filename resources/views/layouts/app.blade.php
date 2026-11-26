@extends('layouts.base')
@php
    $role = auth()->user()->role->value;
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
