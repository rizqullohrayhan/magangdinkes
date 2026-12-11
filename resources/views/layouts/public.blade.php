@extends('layouts.base')
@section('body-class', 'pub')
@section('body')
<header class="navbar navbar-expand-lg bg-white pnav">
    <a href="{{ route('landing') }}" class="navbar-brand pb">
        {{-- <span class="logo">S</span> --}}
        <img src="{{ asset('img/logo-pack-final.png') }}" alt="Logo" class="logo-pack">
        <b>{{ config('app.name') }}</b>
    </a>
    <nav class="navbar-nav flex-row gap-3">
        <a class="nav-link" href="{{ route('landing') }}">Beranda</a>
        <a class="nav-link" href="{{ route('apply') }}">Ajukan Magang</a>
        <a class="nav-link" href="{{ route('status') }}">Cek Status</a>
        <a class="nav-link" href="{{ route('verify') }}">Verifikasi Sertifikat</a>
    </nav>
    <a class="btn btn-primary" href="{{ route('login') }}">Masuk</a>
</header>
@include('partials.flash')
@yield('content')
@hasSection('footer')
    @yield('footer')
@endif
@endsection
