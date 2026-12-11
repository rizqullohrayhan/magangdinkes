@extends('layouts.base')
@section('body-class', 'pub')
@section('body')
<header class="navbar navbar-expand-lg public-navbar">
    <div class="container">
        <a class="navbar-brand public-brand" href="{{ route('landing') }}" aria-label="{{ config('app.name') }} Dinas Kesehatan Jawa Timur">
            <img src="{{ asset('img/logo-pack-final.png') }}" alt="Lambang Jawa Timur dan Dinas Kesehatan Provinsi Jawa Timur">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-navigation"
            aria-controls="public-navigation" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="public-navigation">
            <nav class="navbar-nav public-nav-links">
                <a class="nav-link" href="{{ route('landing') }}">Beranda</a>
                <a class="nav-link" href="{{ route('apply') }}">Ajukan Magang</a>
                <a class="nav-link" href="{{ route('status') }}">Cek Status</a>
                <a class="nav-link" href="{{ route('verify') }}">Verifikasi Sertifikat</a>
            </nav>
            <div class="public-nav-actions">
                <a class="btn btn-primary public-login-button" href="{{ route('login') }}">Masuk</a>
            </div>
        </div>
    </div>
</header>
@include('partials.flash')
@yield('content')
@include('public.partials.footer')
@endsection
