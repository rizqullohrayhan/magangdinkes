@extends('layouts.app')
@section('title','Form Penilaian')
@section('content')
<x-page-title title="Penilaian Peserta" sub="Pilih peserta dengan placement aktif yang Anda bimbing." />
<div class="card"><x-datatable id="supervisor-evaluations-table" :columns="[['title' => 'Peserta'], ['title' => 'Sub-bidang'], ['title' => 'Kehadiran'], ['title' => 'Penilaian']]" mode="client"><tbody>
@forelse($placements as $placement)<tr><td>{{ $placement->intern->user->name }}</td><td>{{ $placement->subdivision->name }}</td><td>{{ $placement->attendance_percent }}%</td><td><a class="btn btn-sm btn-primary" href="{{ route('sv.evaluations.edit',$placement) }}">Buka Form</a></td></tr>@empty<tr><td colspan="4">Tidak ada placement aktif.</td></tr>@endforelse
</tbody></x-datatable></div>
@endsection
