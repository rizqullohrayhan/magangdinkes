@extends('layouts.app')
@section('title','Log Aktivitas Harian')
@section('content')
<x-page-title title="Log Aktivitas Harian" sub="Anda dapat mengubah atau menghapus log berstatus draf atau ditolak." />
<div class="card mb-3"><h3>Tambah Log</h3>@include('in.partials.activity-log-form',['log'=>null])</div>
@foreach($logs as $log)<div class="card mb-3"><div class="d-flex justify-content-between"><h3>{{ $log->date->translatedFormat('j F Y') }}</h3><x-badge :label="$log->status->label()" :color="$log->status->color()" /></div>
@if($log->status === \App\Enums\ActivityLogStatus::REJECTED && $log->supervisor_note)<div class="alert alert-warning">Catatan pembina: {{ $log->supervisor_note }}</div>@endif
@if(in_array($log->status,[\App\Enums\ActivityLogStatus::DRAFT,\App\Enums\ActivityLogStatus::REJECTED],true))@include('in.partials.activity-log-form',['log'=>$log])
<form method="POST" action="{{ route('in.activity-logs.destroy',$log) }}" class="mt-2">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Hapus</button></form>
@else<p>{{ $log->description }} · {{ substr($log->start_time,0,5) }}–{{ substr($log->end_time,0,5) }} @if($log->task) · Tugas: {{ $log->task->title }}@endif</p>@endif
</div>@endforeach
{{ $logs->links() }}
@endsection
