@extends('layouts.app')
@section('title', $readOnly ? 'Daftar Sertifikat' : 'Pengajuan Sertifikat')
@section('content')
<x-page-title :title="$readOnly ? 'Daftar Sertifikat' : 'Pengajuan Sertifikat'" />
<div class="card p-3 mb-3">
    <div class="d-flex flex-wrap gap-3">
        <div>
            <label class="form-label" for="certificate-status-filter">Filter status</label>
            <select data-select2 class="form-select" id="certificate-status-filter">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="certificate-search">Cari nama atau nomor sertifikat</label>
            <input class="form-control" type="search" id="certificate-search">
        </div>
    </div>
</div>
@php
    $columns = [
        ['data' => 'participant', 'title' => 'Peserta', 'orderable' => false],
        ['data' => 'subdivision', 'title' => 'Bidang / Sub-bidang', 'orderable' => false],
        ['data' => 'period', 'title' => 'Periode', 'orderable' => false],
        ['data' => 'status_badge', 'title' => 'Status', 'orderable' => false],
        ['data' => 'number', 'title' => 'Nomor sertifikat', 'orderable' => false, 'defaultContent' => ''],
        ['data' => 'issue_date', 'title' => 'Tanggal terbit', 'orderable' => false, 'defaultContent' => ''],
    ];
    if (! $readOnly) {
        $columns[] = ['data' => 'actions', 'title' => 'Aksi', 'orderable' => false];
    }
@endphp
<div class="card p-3">
    <x-datatable id="certificate-requests-table" mode="server" :columns="$columns"
        :ajax="route($readOnly ? 'ex.certificate-register.data' : 'hr.certificates.data')" search-input="#certificate-search"
        status-filter="#certificate-status-filter" :selectable="! $readOnly"
        :bulk-endpoint="$readOnly ? null : route('hr.certificates.bulk')" :bulk-actions="['generate' => 'Buat draft terpilih']" />
</div>
@endsection
@if (! $readOnly)
    @push('scripts')
        <script src="{{ asset('js/certificate-requests.js') }}" defer></script>
    @endpush
@endif
