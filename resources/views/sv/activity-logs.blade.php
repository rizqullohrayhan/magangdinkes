@extends('layouts.app')
@section('title','Validasi Log Aktivitas')
@section('content')
<x-page-title title="Validasi Log Aktivitas" />
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Peserta</th><th>Tanggal</th><th>Waktu</th><th>Kegiatan</th><th>Tugas</th><th>Keputusan</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->placement->intern->user->name }}</td><td>{{ $log->date->format('d M Y') }}</td><td>{{ substr($log->start_time,0,5) }}–{{ substr($log->end_time,0,5) }}</td><td>{{ $log->description }}</td><td>{{ $log->task?->title ?? '—' }}</td><td><form method="POST" action="{{ route('sv.activity-logs.decision',$log) }}" class="d-flex gap-2">@csrf<select name="decision" class="form-select form-select-sm"><option value="approve">Setujui</option><option value="reject">Tolak</option></select><input name="note" class="form-control form-control-sm" placeholder="Catatan wajib jika ditolak"><button class="btn btn-primary btn-sm">Simpan</button></form></td></tr>
@empty<tr><td colspan="6">Tidak ada log menunggu validasi.</td></tr>@endforelse</tbody></table></div>{{ $logs->links() }}</div>
@endsection
