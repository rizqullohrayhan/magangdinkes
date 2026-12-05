@extends('layouts.app')
@section('title', 'Presensi Hari Ini')
@section('content')
<x-page-title title="Presensi Hari Ini" :sub="$placement->subdivision->name.' / '.$placement->attendanceLocation->name" />
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100 p-3" data-attendance-capture data-photo-mode="{{ $requiresPhoto ? 'live_camera' : 'off' }}">
            <h3>{{ $serverTime->translatedFormat('l, j F Y') }} / {{ $serverTime->format('H:i') }} WIB</h3>
            <p>Radius lokasi <strong>{{ $placement->attendanceLocation->radius_m }} m</strong></p>
            @if ($today)
                <div class="mb-2">
                    <x-badge :status="$today->status" />
                    @if ($today->approval_status === \App\Enums\ApprovalStatus::PENDING)
                        <x-badge :label="'Menunggu persetujuan '.__('terms.supervisor_lower')" color="warning" />
                    @endif
                </div>
                <p>Masuk {{ $today->check_in_at?->format('H:i') ?? '-' }} ({{ $today->check_in_distance_m ?? '-' }} m)</p>
                <p>Pulang {{ $today->check_out_at?->format('H:i') ?? '-' }} ({{ $today->check_out_distance_m ?? '-' }} m)</p>
            @else
                <p>Belum ada presensi hari ini.</p>
            @endif

            @if ($requiresPhoto)
                <div class="ratio ratio-4x3 bg-dark rounded overflow-hidden" data-camera-viewport hidden>
                    <video data-camera-video autoplay playsinline muted class="object-fit-contain"></video>
                    <img data-camera-preview alt="Pratinjau foto presensi" class="object-fit-contain" hidden>
                </div>
                <canvas data-camera-canvas hidden></canvas>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-outline-secondary" data-camera-start disabled>Aktifkan kamera</button>
                    <button type="button" class="btn btn-outline-primary" data-camera-take disabled>Ambil Foto</button>
                    <button type="button" class="btn btn-outline-secondary" data-camera-retry disabled>Ulangi</button>
                </div>
                <p class="small mt-2" data-camera-help>
                    Gunakan koneksi HTTPS dan izinkan akses kamera. Jika kamera tidak dapat digunakan, ajukan
                    <a href="{{ route('in.corrections') }}">Koreksi Presensi</a> untuk diperiksa {{ __('terms.supervisor_lower') }}.
                </p>
            @else
                <p class="small">Mode darurat aktif. Presensi menggunakan lokasi GPS tanpa foto.</p>
            @endif

            <div data-geo-state class="small mt-2" aria-live="polite">Lokasi belum diambil.</div>
            <div><button type="button" class="btn btn-outline-primary mt-2" data-geo-refresh>Ambil lokasi GPS</button></div>

            @foreach (['in' => 'Masuk', 'out' => 'Pulang'] as $type => $label)
                @php($allowed = $type === 'in' ? ! $today?->check_in_at : $today?->check_in_at && ! $today?->check_out_at && ! $beforeCheckOut)
                <form class="mt-3" method="POST" action="{{ route($type === 'in' ? 'in.attendance.check-in' : 'in.attendance.check-out') }}"
                    data-attendance-submit data-allowed="{{ $allowed ? '1' : '0' }}"
                    @if ($requiresPhoto) data-token-url="{{ route('in.attendance.capture-token', $type) }}" @endif>
                    @csrf
                    <button type="submit" class="btn {{ $type === 'in' ? 'btn-primary' : 'btn-success' }} w-100" disabled
                        @if ($type === 'out' && $beforeCheckOut) aria-describedby="checkout-minimum" @endif>Presensi {{ $label }}</button>
                </form>
            @endforeach
            @if ($beforeCheckOut && ! $today?->check_out_at)
                <p id="checkout-minimum" class="small mt-2 mb-1">
                    Presensi pulang baru dapat dilakukan mulai pukul {{ $checkOutMinimum }} WIB.
                    <a href="{{ route('in.attendance') }}">Muat ulang halaman</a> saat waktunya tiba.
                </p>
            @endif
            <p data-attendance-feedback class="small mt-2 mb-0" role="status"></p>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-3">
            <h3>Riwayat Presensi</h3>
            @php($columns = [
                ['data' => 'date', 'name' => 'date', 'title' => 'Tanggal'],
                ['data' => 'check_in_at', 'name' => 'check_in_at', 'title' => 'Masuk'],
                ['data' => 'check_out_at', 'name' => 'check_out_at', 'title' => 'Pulang'],
                ['data' => 'status_badge', 'name' => 'status', 'title' => 'Status'],
                ['data' => 'distance', 'name' => 'distance', 'title' => 'Jarak'],
                ['data' => 'photos', 'name' => 'photos', 'title' => 'Foto'],
            ])
            <x-datatable id="intern-attendance-table" :columns="$columns" :ajax="route('in.attendance.data')" mode="server" />
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/attendance-camera.js') }}" defer></script>
@endpush
