@extends('layouts.app')
@section('title', 'Rekap Kehadiran')
@section('content')
<x-page-title title="Rekap Kehadiran" />
<div class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2"><label for="report-start">Dari</label><input class="form-control" type="date"
                id="report-start" name="period_start" value="{{ $filters['start'] }}"></div>
        <div class="col-md-2"><label for="report-end">Sampai</label><input class="form-control" type="date"
                id="report-end" name="period_end" value="{{ $filters['end'] }}"></div>
        <div class="col-md-3"><label for="report-subdivision">Sub-bidang</label><select data-select2 class="form-select"
                id="report-subdivision" name="subdivision_id">
                <option value="">Semua</option>@foreach($subdivisions as $s)
                <option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
            </select></div>
        <div class="col-md-3"><label for="report-search">Nama peserta</label><input class="form-control"
                id="report-search" type="search"></div>
        <div class="col-md-2"><a id="attendance-export" class="btn btn-outline-secondary"
                href="{{ route('hr.attendance-report.export') }}">CSV</a></div>
    </div>
</div>
@php($columns = [['data' => 'intern', 'name' => 'intern.user.name', 'title' => 'Peserta', 'searchable' => true, 'orderable' => true], ['data' => 'subdivision', 'name' => 'subdivision.name', 'title' => 'Sub-bidang', 'searchable' => false, 'orderable' => true], ['data' => 'present', 'name' => 'present', 'title' => 'Hadir', 'searchable' => false, 'orderable' => false], ['data' => 'late', 'name' => 'late', 'title' => 'Terlambat', 'searchable' => false, 'orderable' => false], ['data' => 'permission', 'name' => 'permission', 'title' => 'Izin', 'searchable' => false, 'orderable' => false], ['data' => 'sick', 'name' => 'sick', 'title' => 'Sakit', 'searchable' => false, 'orderable' => false], ['data' => 'absent', 'name' => 'absent', 'title' => 'Alpa', 'searchable' => false, 'orderable' => false], ['data' => 'percentage', 'name' => 'percentage', 'title' => 'Kehadiran (%)', 'searchable' => false, 'orderable' => false]])
<div class="card p-3"><x-datatable id="attendance-report-table" :columns="$columns"
        :ajax="route('hr.attendance-report.data')" search-input="#report-search"
        :filter-inputs="['#report-start', '#report-end', '#report-subdivision']" mode="server" /></div><small>Rumus
    persentase mengikuti hari kerja berjalan dikurangi izin dan sakit.</small>
@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => { const exportLink = document.getElementById('attendance-export'); const refresh = () => { const params = new URLSearchParams();['report-start', 'report-end', 'report-subdivision'].forEach(id => { const el = document.getElementById(id); if (el.value) params.set(el.name, el.value) }); const text = document.getElementById('report-search').value; if (text) params.set('search', text); exportLink.href = '{{ route('hr.attendance-report.export') }}?' + params.toString() }; document.querySelectorAll('#report-start,#report-end,#report-subdivision,#report-search').forEach(el => el.addEventListener('input', refresh)); });
</script>@endpush