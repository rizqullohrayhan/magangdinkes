@extends('layouts.app')
@section('title', 'Riwayat Penempatan')
@section('content')
    <x-page-title title="Riwayat Penempatan" />
    <div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('apply') }}">Ajukan magang lagi</a></div>
    @forelse ($placements as $placement)
        <section class="card mb-3">
            <h2 class="h5">{{ $placement->subdivision?->name ?? 'Sub-bidang' }}</h2>
            <p>{{ $placement->start_date->format('d/m/Y') }} – {{ $placement->end_date->format('d/m/Y') }}
                <x-badge :status="$placement->status" /></p>
            @if ($placement->cancellation_effective_date)
                <p>Efektif {{ $placement->cancellation_effective_date->format('d/m/Y') }}. {{ $placement->cancellation_reason }}</p>
            @endif
            <p><a href="{{ route('in.placements.history.show', $placement) }}">{{ $placement->attendances_count }} catatan presensi</a></p>
            <x-assessment-download prefix="in" :evaluation="$placement->evaluation" :placement="$placement" />
        @if ($placement->evaluation?->locked_at)
                <p>Nilai akhir: {{ $placement->evaluation->final_score }}</p>
            @endif
            @if ($placement->status !== \App\Enums\PlacementStatus::CANCELLED && $placement->certificate?->status === \App\Enums\CertificateStatus::ISSUED)
                <a href="{{ route('in.certificate.download', $placement->certificate) }}">Unduh sertifikat</a>
            @endif
        </section>
    @empty
        <p>Belum ada riwayat penempatan.</p>
    @endforelse
    @if ($placements instanceof \Illuminate\Contracts\Pagination\Paginator)
        {{ $placements->links() }}
    @endif
@endsection
