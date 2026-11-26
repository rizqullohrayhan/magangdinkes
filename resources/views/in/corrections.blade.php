@extends('layouts.app')
@section('title','Koreksi Presensi')
@section('content')
<x-page-title title="Koreksi Presensi" sub="Pilih presensi Anda dan masukkan waktu yang benar." />
@error('attendance_id')<div class="alert alert-danger">{{ $message }}</div>@enderror
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Koreksi</th></tr></thead><tbody>
@forelse($attendances as $attendance)<tr><td>{{ $attendance->date->format('d M Y') }}</td><td>{{ $attendance->check_in_at?->format('H:i') ?? '—' }}</td><td>{{ $attendance->check_out_at?->format('H:i') ?? '—' }}</td><td>
<form method="POST" action="{{ route('in.corrections.store',$attendance) }}" class="row g-2">@csrf
<div class="col-md-3"><input class="form-control" type="datetime-local" name="proposed_check_in_at" aria-label="Waktu masuk yang diusulkan"></div><div class="col-md-3"><input class="form-control" type="datetime-local" name="proposed_check_out_at" aria-label="Waktu pulang yang diusulkan"></div><div class="col-md-4"><input class="form-control" name="reason" placeholder="Alasan koreksi" required></div><div class="col-md-2"><button class="btn btn-primary">Ajukan</button></div></form>
@foreach($attendance->corrections as $correction)<div class="small mt-2">{{ $correction->reason }} · {{ $correction->status->label() }} @if($correction->note) — {{ $correction->note }}@endif</div>@endforeach
</td></tr>@empty<tr><td colspan="4">Belum ada presensi yang dapat dikoreksi.</td></tr>@endforelse</tbody></table></div>{{ $attendances->links() }}</div>
@endsection
