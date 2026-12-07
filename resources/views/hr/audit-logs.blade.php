@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<x-page-title title="Audit Log" />
<div class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label for="audit-user">Pengguna</label><select data-select2 class="form-select" id="audit-user" data-ajax-url="{{ route('hr.lookups.audit-users') }}"
                name="user_id">
                <option value="">Semua pengguna</option>@foreach($users as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach
            </select></div>
        <div class="col-md-3"><label for="audit-from">Dari tanggal</label><input class="form-control" id="audit-from"
                type="date" name="from"></div>
        <div class="col-md-3"><label for="audit-to">Sampai tanggal</label><input class="form-control" id="audit-to"
                type="date" name="to"></div>
        <div class="col-md-2"><a id="audit-export" class="btn btn-outline-secondary"
                href="{{ route('hr.audit-logs.export') }}">Ekspor CSV</a></div>
    </div>
</div>
@php($columns = [['data' => 'created_at', 'name' => 'created_at', 'title' => 'Waktu', 'searchable' => false, 'orderable' => true], ['data' => 'user_name', 'name' => 'user.name', 'title' => 'Pengguna', 'searchable' => true, 'orderable' => false], ['data' => 'action', 'name' => 'action', 'title' => 'Aksi', 'searchable' => true, 'orderable' => true], ['data' => 'table_name', 'name' => 'table_name', 'title' => 'Objek', 'searchable' => true, 'orderable' => true], ['data' => 'record_id', 'name' => 'record_id', 'title' => 'ID Rekaman', 'searchable' => false, 'orderable' => true], ['data' => 'ip_address', 'name' => 'ip_address', 'title' => 'Alamat IP', 'searchable' => false, 'orderable' => false]])
<div class="card p-3"><x-datatable id="audit-logs-table" :columns="$columns" :ajax="route('hr.audit-logs.data')"
        :filter-inputs="['#audit-user', '#audit-from', '#audit-to']" mode="server" /></div>
@endsection
@push('scripts')
    <script>document.addEventListener('DOMContentLoaded', () => { const a = document.getElementById('audit-export'); const sync = () => { const p = new URLSearchParams();['audit-user', 'audit-from', 'audit-to'].forEach(id => { const e = document.getElementById(id); if (e.value) p.set(e.name, e.value) }); a.href = '{{ route('hr.audit-logs.export') }}?' + p.toString() }; document.querySelectorAll('#audit-user,#audit-from,#audit-to').forEach(e => e.addEventListener('change', sync)); });</script>
@endpush