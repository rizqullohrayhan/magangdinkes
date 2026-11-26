@extends('layouts.public')
@section('title', 'Atur Ulang Kata Sandi')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4"><div class="card">
    <h2>Atur ulang kata sandi</h2>
    <form method="POST" action="{{ route('password.update') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
        <label class="form-label" for="password">Kata sandi baru</label><input class="form-control" id="password" name="password" type="password" required>
        <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required>
        <button class="btn btn-primary w-100 mt-3">Simpan kata sandi</button>
    </form>
</div></div>
@endsection
