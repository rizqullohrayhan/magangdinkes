@extends('layouts.app')
@section('title','Pengajuan Sertifikat')
@section('content')
<x-page-title title="Pengajuan Sertifikat" />
<div class="card table-responsive"><table class="table"><thead><tr><th>Peserta</th><th>Bidang / Sub-bidang</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead><tbody>@foreach($placements as $p)@php($c=$p->certificate)<tr><td>{{ $p->intern?->user?->name }}</td><td>{{ $p->subdivision?->division?->name }} / {{ $p->subdivision?->name }}</td><td>{{ $p->start_date->format('d/m/Y') }}–{{ $p->end_date->format('d/m/Y') }}</td><td>{{ $c?->status?->label() ?? 'Belum diajukan' }}</td><td>@if(!$c)<form method="post" action="{{ route('hr.certificates.request',$p) }}">@csrf<button class="btn btn-sm btn-primary">Ajukan sertifikat</button></form>@elseif($c->status->value==='issued')<form method="post" action="{{ route('hr.certificates.revoke',$c) }}">@csrf<input name="revocation_reason" required placeholder="Alasan pencabutan"><button class="btn btn-sm btn-danger">Cabut</button></form>@endif</td></tr>@endforeach</tbody></table></div>{{ $placements->links() }}
@endsection
