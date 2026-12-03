@extends('layouts.app')
@section('title','Validasi Log Aktivitas')
@section('content')
<x-page-title title="Validasi Log Aktivitas" />
@php
    $columns=[['data'=>'intern_name','name'=>'intern_name','title'=>'Peserta'],['data'=>'date','name'=>'date','title'=>'Tanggal'],['data'=>'time','name'=>'start_time','title'=>'Waktu','searchable'=>false],['data'=>'description','name'=>'description','title'=>'Kegiatan'],['data'=>'task_title','name'=>'task.title','title'=>'Tugas'],['data'=>'status_badge','name'=>'status','title'=>'Status','searchable'=>false],['data'=>'actions','name'=>'actions','title'=>'Keputusan','searchable'=>false,'orderable'=>false]]
@endphp
<div class="card p-3">
    <x-datatable id="supervisor-activity-logs-table" :columns="$columns" :ajax="route('sv.activity-logs.data')" mode="server" selectable :bulk-endpoint="route('sv.bulk.activity-logs')" :bulk-actions="['approve' => 'Setujui terpilih', 'reject' => 'Tolak terpilih']" bulk-subject="log aktivitas" />
</div>@endsection
