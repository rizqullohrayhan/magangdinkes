@extends('layouts.app')
@section('title','Validasi Log Aktivitas')
@section('content')
<x-page-title title="Validasi Log Aktivitas" />
@php
    $columns=[['data'=>'intern_name','name'=>'intern_name','title'=>'Peserta'],['data'=>'date','name'=>'date','title'=>'Tanggal'],['data'=>'time','name'=>'start_time','title'=>'Waktu'],['data'=>'description','name'=>'description','title'=>'Kegiatan'],['data'=>'task_title','name'=>'task.title','title'=>'Tugas'],['data'=>'status_badge','name'=>'status','title'=>'Status'],['data'=>'actions','name'=>'actions','title'=>'Keputusan']]
@endphp
<div class="card p-3">
    <x-datatable id="supervisor-activity-logs-table" :columns="$columns" :ajax="route('sv.activity-logs.data')" mode="server" />
</div>@endsection
