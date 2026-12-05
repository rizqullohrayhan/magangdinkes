@extends('layouts.app')
@section('title', 'Log Aktivitas Harian')
@section('content')
<x-page-title title="Log Aktivitas Harian" sub="Anda dapat mengubah atau menghapus log berstatus draf atau ditolak." />
<div class="card mb-3">
    <h3>Tambah Log</h3>
    @include('in.partials.activity-log-form', ['log' => null, 'placement' => $placement, 'tasks' => $tasks])
</div>
@php($columns = [['data' => 'date', 'name' => 'date', 'title' => 'Tanggal'], ['data' => 'time', 'name' => 'start_time', 'title' => 'Waktu'], ['data' => 'description', 'name' => 'description', 'title' => 'Kegiatan'], ['data' => 'task_title', 'name' => 'task.title', 'title' => 'Tugas'], ['data' => 'status_badge', 'name' => 'status', 'title' => 'Status'], ['data' => 'supervisor_note', 'name' => 'supervisor_note', 'title' => 'Catatan '.__('terms.supervisor_lower')], ['data' => 'actions', 'name' => 'actions', 'title' => 'Aksi']])
<div class="card p-3">
    <h3>Riwayat log</h3>
    <x-datatable id="intern-activity-logs-table" :columns="$columns"
        :ajax="route('in.activity-logs.data')" mode="server" />
</div>@endsection