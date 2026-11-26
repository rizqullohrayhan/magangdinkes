@extends('layouts.app')
@section('title','Persetujuan Koreksi Presensi')
@section('content')
<x-page-title title="Koreksi Presensi" />
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Peserta & tanggal</th><th>Alasan</th><th>Waktu saat ini</th><th>Usulan</th><th>Keputusan</th></tr></thead><tbody>
@forelse($corrections as $correction)@php($attendance=$correction->attendance)<tr><td>{{ $attendance->placement->intern->user->name }}<br>{{ $attendance->date->format('d M Y') }}</td><td>{{ $correction->reason }}</td><td>{{ $attendance->check_in_at?->format('H:i') ?? '—' }} / {{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td><td>{{ $correction->proposed_check_in_at?->format('d M H:i') ?? '—' }} / {{ $correction->proposed_check_out_at?->format('d M H:i') ?? '—' }}</td><td><form method="POST" action="{{ route('sv.approvals.correction',$correction) }}" class="d-flex gap-2">@csrf<select name="decision" class="form-select form-select-sm"><option value="approve">Setujui</option><option value="reject">Tolak</option></select><input name="note" class="form-control form-control-sm" placeholder="Alasan jika ditolak"><button class="btn btn-primary btn-sm">Simpan</button></form></td></tr>
@empty<tr><td colspan="5">Tidak ada koreksi menunggu persetujuan.</td></tr>@endforelse</tbody></table></div>{{ $corrections->links() }}</div>
@endsection
