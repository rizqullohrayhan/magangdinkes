@extends('layouts.public')
@section('title', 'Verifikasi Sertifikat')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4"><div class="card">
    <div class="eyebrow">Publik</div><h2 style="margin:4px 0 12px">Verifikasi Sertifikat</h2>
    <form method="POST" action="{{ route('verify.submit') }}">@csrf
        <label class="form-label" for="number">Nomor sertifikat</label><input class="form-control" id="number" name="number" value="{{ old('number') }}" required>
        <x-captcha />
        <button class="btn btn-primary mt-2">Verifikasi</button>
    </form>
    {{-- Tampilkan HANYA data minimum: nama, nomor, bidang, periode, status --}}
    @if ($c = session('cert'))
        <div style="margin-top:18px"><x-badge :label="ucfirst($c['status'] ?? 'tidak ditemukan')" />
        @if(isset($c['name']))<table class="table table-sm" style="min-width:0;margin-top:10px"><tr><td>Nama</td><td><b>{{ $c['name'] }}</b></td></tr><tr><td>Nomor</td><td>{{ $c['number'] }}</td></tr><tr><td>Bidang</td><td>{{ $c['field'] }}</td></tr><tr><td>Periode</td><td>{{ $c['period'] }}</td></tr></table>@endif</div>
    @endif
</div></div>
@endsection
