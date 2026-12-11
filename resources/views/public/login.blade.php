@extends('layouts.public')
@section('title', 'Masuk')
@section('content')
    <div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4">
        <div class="card">
            <div class="text-center">
                <img src="{{ asset('img/logo_dinkes.png') }}" alt="Logo" class="logo-dinkes m-auto">
                <h2 style="margin:10px 0 2px">Masuk</h2>
                <p style="color:var(--muted);margin:0">Gunakan akun {{ config('app.name') }} Anda</p>
            </div>
            <form method="POST" action="{{ route('login.submit') }}">@csrf
                <label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email"
                    type="email" value="{{ old('email') }}" required>
                <label class="form-label" for="password">Kata sandi</label><input class="form-control" id="password"
                    name="password" type="password" required>
                <x-captcha />
                <button class="btn btn-primary w-100 d-inline-flex justify-content-center mt-2">Masuk</button>
            </form>
            <p class="text-center mt-3"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
            <p class="text-center" style="margin:14px 0 0">Belum punya pengajuan? <a class="link-primary fw-semibold"
                    href="{{ route('apply') }}">Ajukan magang</a></p>
        </div>
    </div>
@endsection