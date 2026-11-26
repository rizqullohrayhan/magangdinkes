@extends('layouts.public')
@section('title', 'Cek Status')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="card">
        <div class="eyebrow">Pengajuan</div>
        <h2 style="margin:4px 0 12px">Cek status pengajuan</h2>
        @if (session('tracking_code'))
            <div class="alert alert-success">Kode pelacakan Anda: <strong>{{ session('tracking_code') }}</strong>. Simpan kode ini untuk mengecek status.</div>
        @endif
        @if (!empty($notFound))
            <div class="alert alert-warning" role="status">Kode pelacakan tidak ditemukan.</div>
        @endif
        <form method="POST" action="{{ route('status.submit') }}">
            @csrf
            <label class="form-label" for="tracking_code">Kode pelacakan</label>
            <input class="form-control" id="tracking_code" name="tracking_code" value="{{ old('tracking_code', session('tracking_code')) }}" placeholder="PKL-2026-ABC234" required>
            <x-captcha />
            <button class="btn btn-primary mt-2">Cek status</button>
        </form>
        @if ($result)
            <div class="mt-4">
                <div class="mb-3"><span class="text-secondary">Kode:</span> <strong>{{ $result['tracking_code'] }}</strong></div>
                <x-badge :label="$result['status']" :type="$result['color']" />
                @if ($result['rejection_reason'])
                    <div class="alert alert-danger mt-3"><strong>Alasan penolakan:</strong> {{ $result['rejection_reason'] }}</div>
                @endif
                <h3 class="h5 mt-4">Riwayat pengajuan</h3>
                <ol class="list-group list-group-numbered">
                    @foreach ($result['histories'] as $history)
                        <li class="list-group-item">
                            <strong>{{ $history['status'] }}</strong>
                            <span class="text-secondary">{{ $history['created_at']?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                            @if ($history['note']) <div>{{ $history['note'] }}</div> @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>
</div>
@endsection
