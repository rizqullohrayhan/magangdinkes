@extends('layouts.app')
@section('title','Form Penilaian')
@section('content')
<x-page-title title="Penilaian Peserta" sub="Pilih peserta dengan placement aktif yang Anda bimbing." />
<div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Peserta</th><th>Sub-bidang</th><th>Kehadiran</th><th>Penilaian</th></tr></thead><tbody>
@forelse($placements as $placement)<tr><td>{{ $placement->intern->user->name }}</td><td>{{ $placement->subdivision->name }}</td><td>{{ $placement->attendance_percent }}%</td><td><a class="btn btn-sm btn-primary" href="{{ route('sv.evaluations.edit',$placement) }}">Buka Form</a></td></tr>@empty<tr><td colspan="4">Tidak ada placement aktif.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
