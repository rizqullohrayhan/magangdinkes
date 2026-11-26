@extends('layouts.app')
@section('title','Peserta Bimbingan')
@section('content')
<x-page-title title="Peserta Bimbingan" sub="Hanya placement aktif di bawah bimbingan Anda." />
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Peserta</th><th>Sub-bidang</th><th>Kehadiran</th><th>Log</th><th>Tugas aktif</th><th>Placement</th></tr></thead><tbody>
@forelse($placements as $placement)<tr><td>{{ $placement->intern->user->name }}<div class="small text-muted">{{ $placement->intern->user->email }}</div></td><td>{{ $placement->subdivision->division->name }} · {{ $placement->subdivision->name }}</td><td><span class="{{ $placement->attendance_percent < $minAttendance ? 'text-danger fw-bold' : '' }}">{{ $placement->attendance_percent }}%</span> ({{ $placement->valid_attendances_count }}/{{ $placement->attendances_count }}) @if($placement->attendance_percent < $minAttendance)<x-badge label="Di bawah ambang {{ $minAttendance }}%" color="danger" />@endif</td><td>{{ $placement->activity_logs_count }}</td><td>{{ $placement->active_tasks_count }}</td><td>{{ $placement->start_date->format('d M Y') }}–{{ $placement->end_date->format('d M Y') }}</td></tr>
@empty<tr><td colspan="6">Belum ada peserta dengan placement aktif.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
