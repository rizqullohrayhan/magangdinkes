@extends('layouts.public')
@section('title', 'Cek Status')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4"><div class="card">
    <div class="eyebrow">Pengajuan</div><h2 style="margin:4px 0 12px">Cek Status Pengajuan</h2>
    <form method="POST" action="{{ route('status.submit') }}">@csrf
        <label class="form-label" for="code">Kode pengajuan</label><input class="form-control" id="code" name="code" value="{{ old('code', 'PKL-2026-0147') }}" required>
        <x-captcha />
        <button class="btn btn-primary mt-2">Cek</button>
    </form>
    @if ($r = session('result'))
        <div style="margin-top:18px"><x-badge :label="$r['status']" />
            <div class="tl" style="margin-top:14px">@foreach ($r['steps'] as $label => $done)<div class="{{ $done ? 'd' : '' }}"><b>{{ $label }}</b></div>@endforeach</div></div>
    @endif
</div></div>
@endsection
