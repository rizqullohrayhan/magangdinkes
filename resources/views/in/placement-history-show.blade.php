@extends('layouts.app')
@section('title', 'Presensi Penempatan')
@section('content')
    <x-page-title title="Presensi Penempatan" />
    <a href="{{ route('in.placements.history') }}">Kembali ke riwayat penempatan</a>
    <section class="card mt-3">
        <h2 class="h5">{{ $placement->subdivision?->name }}</h2>
        <p><x-badge :status="$placement->status" /></p>
        @if ($placement->evaluation?->locked_at)<p>Nilai akhir: {{ $placement->evaluation->final_score }}</p>@endif
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Status</th><th>Persetujuan</th></tr></thead>
            <tbody>
                @forelse ($attendances as $attendance)
                    <tr><td>{{ $attendance->date->format('d/m/Y') }}</td><td>{{ $attendance->status->label() }}</td><td>{{ $attendance->approval_status?->label() ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada catatan presensi.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $attendances->links() }}
    </section>
@endsection
