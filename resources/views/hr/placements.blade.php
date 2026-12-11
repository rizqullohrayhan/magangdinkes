@extends('layouts.app')
@section('title', 'Penempatan')
@section('content')
<x-page-title title="Penempatan Magang" />
<div class="card mb-3 p-3">
    <div class="row g-2">
        <div class="col-md-4">
            <label for="placement-status">Status</label>
            <select data-select2 id="placement-status" class="form-select">
                <option value="">Semua status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="placement-search">Cari peserta atau kode pengajuan</label>
            <input id="placement-search" class="form-control" type="search">
        </div>
        <div class="col-md-4">
            <label for="placement-application">Kode pengajuan</label>
            <input id="placement-application" name="application_code" class="form-control" type="search">
        </div>
        <div class="col-md-4">
            <label for="placement-subdivision">Sub-bidang</label>
            <select data-select2 id="placement-subdivision" name="subdivision_id" class="form-select">
                <option value="">Semua sub-bidang</option>
                @foreach ($subdivisions as $subdivision)<option value="{{ $subdivision->id }}">{{ $subdivision->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="placement-supervisor">{{ __('terms.supervisor') }}</label>
            <select data-select2 id="placement-supervisor" data-ajax-url="{{ route('hr.lookups.placement-supervisors') }}" name="supervisor_id" class="form-select">
                <option value="">Semua</option>
                @foreach ($supervisors as $supervisor)<option value="{{ $supervisor->id }}">{{ $supervisor->user?->name }}</option>@endforeach
            </select>
        </div>
    </div>
</div>
@php($columns = [
    ['data' => 'intern_name', 'name' => 'intern_name', 'title' => 'Peserta', 'searchable' => true, 'orderable' => true],
    ['data' => 'tracking_code', 'name' => 'tracking_code', 'title' => 'Kode', 'searchable' => true, 'orderable' => false],
    ['data' => 'division_name', 'name' => 'division_name', 'title' => 'Bidang', 'searchable' => false, 'orderable' => false],
    ['data' => 'subdivision_name', 'name' => 'subdivision_name', 'title' => 'Sub-bidang', 'searchable' => false, 'orderable' => false],
    ['data' => 'supervisor_name', 'name' => 'supervisor_name', 'title' => __('terms.supervisor'), 'searchable' => false, 'orderable' => false],
    ['data' => 'location_name', 'name' => 'location_name', 'title' => 'Lokasi', 'searchable' => false, 'orderable' => false],
    ['data' => 'start_date', 'name' => 'start_date', 'title' => 'Mulai', 'searchable' => false, 'orderable' => true],
    ['data' => 'end_date', 'name' => 'end_date', 'title' => 'Selesai', 'searchable' => false, 'orderable' => true],
    ['data' => 'status_badge', 'name' => 'status', 'title' => 'Status', 'searchable' => false, 'orderable' => true],
    ['data' => 'actions', 'name' => 'actions', 'title' => 'Aksi', 'searchable' => false, 'orderable' => false],
])
<div class="card p-3">
    <x-datatable id="placements-table" :columns="$columns" :ajax="route('hr.placements.data')"
        search-input="#placement-search" status-filter="#placement-status" mode="server"
        :filter-inputs="['#placement-application', '#placement-subdivision', '#placement-supervisor']" />
</div>
<div class="modal fade" id="edit-placement-modal" tabindex="-1" aria-labelledby="edit-placement-title" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="edit-placement-form" method="POST" data-supervisor-placeholder="{{ 'Pilih '.__('terms.supervisor_lower') }}" data-placement-options="{{ $optionsUrl }}" data-action-template="{{ url('/sdmk/penempatan/__ID__') }}">
            @csrf @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="edit-placement-title">Ubah penempatan</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="text-danger" data-placement-options-error role="alert" hidden>Pilihan penempatan gagal dimuat.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="edit-start">Tanggal mulai</label>
                        <input class="form-control" id="edit-start" name="start_date" type="date" required>
                    </div>
                    <div class="col-md-6">
                        <label for="edit-end">Tanggal selesai</label>
                        <input class="form-control" id="edit-end" name="end_date" type="date" required>
                    </div>
                </div>
                <label class="form-label mt-3" for="edit-subdivision">Sub-bidang</label>
                <select data-select2 data-always-search class="form-select" id="edit-subdivision" name="subdivision_id" required></select>
                <label class="form-label mt-3" for="edit-supervisor">{{ __('terms.supervisor') }}</label>
                <select data-select2 class="form-select" id="edit-supervisor" data-ajax-url="{{ route('hr.lookups.subdivision-supervisors') }}" name="supervisor_id" required></select>
                <label class="form-label mt-3" for="edit-location">Lokasi presensi</label>
                <select data-select2 class="form-select" id="edit-location" name="attendance_location_id" required></select>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" disabled>Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-placement-action="edit"]');
        if (!button) return;

        const form = document.getElementById('edit-placement-form');
        form.action = form.dataset.actionTemplate.replace('__ID__', button.dataset.placementId);
        form.dataset.placementId = button.dataset.placementId;
        form.dataset.defaultSubdivision = button.dataset.subdivision;
        form.dataset.defaultSupervisor = button.dataset.supervisor;
        form.dataset.defaultLocation = button.dataset.location;
        form.elements.start_date.value = button.dataset.start;
        form.elements.end_date.value = button.dataset.end;
        form.elements.end_date.dispatchEvent(new Event('date:sync'));
        form.elements.start_date.dispatchEvent(new Event('change'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('edit-placement-modal')).show();
    });
</script>
@endpush
