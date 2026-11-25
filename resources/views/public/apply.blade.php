@extends('layouts.public')
@section('title', 'Ajukan Magang')
@section('content')
    <div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4">
        <div class="card">
            <div class="eyebrow">Pengajuan</div>
            <h2 style="margin:4px 0 0">Form Pengajuan Magang</h2>
            <form method="POST" action="{{ route('apply.submit') }}" enctype="multipart/form-data">
                @csrf
                <label class="form-label required" for="full_name">Nama lengkap</label>
                <input class="form-control" id="full_name" name="full_name" value="{{ old('full_name') }}" required>
                <label class="form-label required" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required>
                <label class="form-label required" for="phone">No Hanphone</label>
                <input class="form-control" id="phone" name="phone" type="number" value="{{ old('phone') }}" required>
                <label class="form-label required" for="address">Alamat Domisili</label>
                <input class="form-control" id="address" name="address" type="number" value="{{ old('address') }}" required>
                <label class="form-label required" for="institution_name">Institusi</label>
                <input class="form-control" id="institution_name" name="institution_name" value="{{ old('institution_name') }}" required>
                <label class="form-label required" for="major">Jurusan/Prodi</label>
                <input class="form-control" id="major" name="major" value="{{ old('major') }}" required>
                <label class="form-label required" for="preferred_division_id">Bidang pilihan</label>
                <select class="form-select" id="preferred_division_id" name="preferred_division_id">
                    @foreach (config('demo.fields') as $f)
                        <option value="{{ $f[0] }}">{{ $f[0] }} (sisa {{ $f[1] - $f[2] }})</option>
                    @endforeach
                </select>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label required" for="requested_start_date">Mulai</label>
                        <input class="form-control" id="requested_start_date" type="date" name="requested_start_date" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label required" for="requested_end_date">Selesai</label>
                        <input class="form-control" id="requested_end_date" type="date" name="requested_end_date" required>
                    </div>
                </div>
                <label class="form-label required" for="letter">Surat pengantar dan berkas lainnya (jadikan dalam satu PDF)</label>
                <input class="form-control" id="letter" type="file" name="letter" accept=".pdf" required>
                <x-captcha />
                <button class="btn btn-primary w-100 d-inline-flex justify-content-center mt-2">Kirim Pengajuan</button>
            </form>
        </div>
    </div>
@endsection