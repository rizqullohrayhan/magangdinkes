@extends('layouts.public')
@section('title', 'Ajukan Magang')
@section('content')
    <div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4">
        <div class="card">
            <div class="eyebrow">Pengajuan</div>
            <h2 style="margin:4px 0 0">Form Pengajuan Magang</h2>
            <form method="POST" action="{{ route('apply.submit') }}" enctype="multipart/form-data">
                @csrf
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" required>
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required>
                <label class="form-label" for="phone">No Hanphone</label>
                <input class="form-control" id="phone" name="phone" type="number" value="{{ old('phone') }}" required>
                <label class="form-label" for="institution">Institusi</label>
                <input class="form-control" id="institution" name="institution" value="{{ old('institution') }}" required>
                <label class="form-label" for="field">Bidang pilihan</label>
                <select class="form-select" id="field" name="field">
                    @foreach (config('demo.fields') as $f)
                        <option value="{{ $f[0] }}">{{ $f[0] }} (sisa {{ $f[1] - $f[2] }})</option>
                    @endforeach
                </select>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="start_date">Mulai</label>
                        <input class="form-control" id="start_date" type="date" name="start_date" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="end_date">Selesai</label>
                        <input class="form-control" id="end_date" type="date" name="end_date" required>
                    </div>
                </div>
                <label class="form-label" for="letter">Surat pengantar (PDF)</label>
                <input class="form-control" id="letter" type="file" name="letter" accept=".pdf" required>
                <x-captcha />
                <button class="btn btn-primary w-100 d-inline-flex justify-content-center mt-2">Kirim Pengajuan</button>
            </form>
        </div>
    </div>
@endsection