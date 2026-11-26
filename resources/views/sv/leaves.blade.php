@extends('layouts.app')
@section('title','Persetujuan Izin / Sakit')
@section('content')
<x-page-title title="Persetujuan Izin / Sakit" />
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Peserta</th><th>Jenis & tanggal</th><th>Alasan</th><th>Lampiran</th><th>Keputusan</th></tr></thead><tbody>
@forelse($leaves as $leave)<tr><td>{{ $leave->placement->intern->user->name }}</td><td>{{ $leave->type->label() }}<br>{{ $leave->start_date->format('d M Y') }}–{{ $leave->end_date->format('d M Y') }}</td><td>{{ $leave->reason }}</td><td><a href="{{ route('sv.approvals.leave-attachment',$leave) }}">Unduh lampiran</a></td><td><form method="POST" action="{{ route('sv.approvals.leave',$leave) }}" class="d-flex gap-2">@csrf<select name="decision" class="form-select form-select-sm"><option value="approve">Setujui</option><option value="reject">Tolak</option></select><input name="note" class="form-control form-control-sm" placeholder="Alasan jika ditolak"><button class="btn btn-primary btn-sm">Simpan</button></form></td></tr>
@empty<tr><td colspan="5">Tidak ada izin/sakit menunggu persetujuan.</td></tr>@endforelse</tbody></table></div>{{ $leaves->links() }}</div>
@endsection
