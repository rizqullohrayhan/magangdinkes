@extends('layouts.app')
@section('title', 'Presensi Penempatan')
@section('content')
    <x-page-title title="Presensi Penempatan" />
    <a href="{{ route('in.placements.history') }}">Kembali ke riwayat penempatan</a>
    <section class="card mt-3">
        <h2 class="h5">{{ $placement->subdivision?->name }}</h2>
        <p><x-badge :status="$placement->status" /></p>
        <x-assessment-download prefix="in" :evaluation="$placement->evaluation" :placement="$placement" />
        @if ($placement->evaluation?->locked_at)<p>Nilai akhir: {{ $placement->evaluation->final_score }}</p>@endif
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Status</th><th>Persetujuan</th></tr></thead>
            <tbody>
                @forelse ($attendances as $attendance)
                    <tr><td>{{ $attendance->date->format('d/m/Y') }}</td><td>{{ $attendance->status->label() }}</td><td>{{ $attendance->approval_status?->label() ?? '—' }}@foreach($attendance->corrections as $correction)
                        <div>Koreksi {{ $correction->status->label() }}</div>
                    @endforeach</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada catatan presensi.@foreach($attendance->corrections as $correction)
                        <div>Koreksi {{ $correction->status->label() }}</div>
                    @endforeach</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $attendances->links() }}
    </section>
    <section class="card card-body mt-3">
        <h2 class="h5">Riwayat kegiatan dan pengajuan</h2>
        @if($placement->evaluation && !$placement->evaluation->locked_at)<p>Penilaian belum dikunci.</p>@endif
        <x-datatable id="placement-history-work" :columns="['Jenis', 'Keterangan', 'Status']">
            <tbody>
                @foreach($placement->leaveRequests as $leave)
                    <tr><td>Izin</td><td>{{ $leave->start_date->format('d/m/Y') }} / {{ $leave->reason }}</td><td>{{ $leave->status->label() }}</td></tr>
                @endforeach
                @foreach($placement->activityLogs as $log)
                    <tr><td>Log aktivitas</td><td>{{ $log->date->format('d/m/Y') }} / {{ $log->description }}</td><td>{{ $log->status->label() }}</td></tr>
                @endforeach
                @foreach($placement->tasks as $task)
                    <tr><td>Tugas</td><td>{{ $task->title }}</td><td>{{ $task->status->label() }}</td></tr>
                @endforeach
                @foreach($placement->finalReports as $report)
                    <tr><td>Laporan akhir</td><td>Versi {{ $report->version }}</td><td>{{ $report->status->label() }}</td></tr>
                @endforeach
            </tbody>
        </x-datatable>
    </section>
@endsection
