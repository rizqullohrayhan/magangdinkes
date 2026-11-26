@extends('layouts.public')
@section('title', 'Lupa Kata Sandi')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4"><div class="card">
    <h2>Lupa kata sandi</h2><p>Masukkan email akun untuk menerima tautan pengaturan ulang.</p>
    <form method="POST" action="{{ route('password.email') }}">@csrf
        <label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required>
        <button class="btn btn-primary w-100 mt-3">Kirim tautan</button>
    </form>
    <a class="mt-3" href="{{ route('login') }}">Kembali ke halaman masuk</a>
</div></div>
@endsection
