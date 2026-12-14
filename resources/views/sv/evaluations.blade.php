@extends('layouts.app')
@section('title','Form Penilaian')
@section('content')
<x-page-title title="Penilaian Peserta" sub="Pilih peserta dengan placement aktif yang Anda bimbing." />
<div class="card"><x-datatable id="supervisor-evaluations-table" :columns="[['title' => 'Peserta'], ['title' => 'Sub-bidang'], ['title' => 'Kehadiran'], ['title' => 'Penilaian']]" mode="client"><tbody>
@forelse($placements as $placement)<tr><td>{{ $placement->intern->user->name }}</td><td>{{ $placement->subdivision->name }}</td><td>{{ $placement->attendance_percent }}%</td><td><a class="btn btn-sm btn-primary" href="{{ route('sv.evaluations.edit',$placement) }}">Buka Form</a><x-assessment-download prefix="sv" :evaluation="$placement->evaluation" :placement="$placement" /></td></tr>@empty<tr><td colspan="4">Tidak ada placement aktif.</td></tr>@endforelse
</tbody></x-datatable></div>
@if($completed->isNotEmpty())
    <section class="card mt-3">
        <h3>Penilaian Penempatan Selesai</h3>
        @foreach($completed as $placement)
            <p>{{ $placement->intern->user->name }} | {{ $placement->subdivision->name }} | {{ $placement->start_date->format('d/m/Y') }} - {{ $placement->end_date->format('d/m/Y') }}</p>
            <x-assessment-download prefix="sv" :evaluation="$placement->evaluation" :placement="$placement" />
        @endforeach
    </section>
@endif
@endsection
