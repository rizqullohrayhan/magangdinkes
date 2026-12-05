@extends('layouts.app')
@section('title', 'Verifikasi Pengajuan')
@section('content')
<x-page-title title="Verifikasi Pengajuan" />
<div class="card mb-3 p-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label" for="application-status">Status</label><select class="form-select" name="status" id="application-status"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select></div>
        <div class="col-md-8"><label class="form-label" for="application-search">Pencarian</label><input class="form-control" id="application-search" type="search" aria-label="Cari nama, email, NIM/NIS, atau kode pelacakan" placeholder="Nama, email, NIM/NIS, atau kode pelacakan"></div>
    </div>
</div>
@php
    $columns = [
        ['data' => 'full_name', 'name' => 'full_name', 'title' => 'Pemohon', 'searchable' => true, 'orderable' => true],
        ['data' => 'email', 'name' => 'email', 'title' => 'Email', 'searchable' => true, 'orderable' => true],
        ['data' => 'student_number', 'name' => 'student_number', 'title' => 'NIM/NIS', 'searchable' => true, 'orderable' => true],
        ['data' => 'institution_name', 'name' => 'institution_name', 'title' => 'Institusi', 'searchable' => true, 'orderable' => true],
        ['data' => 'subdivision', 'name' => 'preferredSubdivision.name', 'title' => 'Sub-bidang pilihan', 'searchable' => false, 'orderable' => false],
        ['data' => 'requested_start_date', 'name' => 'requested_start_date', 'title' => 'Mulai diminta', 'searchable' => false, 'orderable' => true],
        ['data' => 'requested_end_date', 'name' => 'requested_end_date', 'title' => 'Selesai diminta', 'searchable' => false, 'orderable' => true],
        ['data' => 'tracking_code', 'name' => 'tracking_code', 'title' => 'Kode pelacakan', 'searchable' => true, 'orderable' => true],
        ['data' => 'status_badge', 'name' => 'status', 'title' => 'Status', 'searchable' => false, 'orderable' => true],
        ['data' => 'cover_letter', 'name' => 'cover_letter', 'title' => 'Surat', 'searchable' => false, 'orderable' => false],
        ['data' => 'actions', 'name' => 'actions', 'title' => 'Aksi', 'searchable' => false, 'orderable' => false],
        ['data' => 'rejection_reason_display', 'name' => 'rejection_reason', 'title' => 'Alasan penolakan', 'searchable' => false, 'orderable' => false],
    ];
@endphp
<div class="card p-3">
    <x-datatable id="applications-table" :columns="$columns" :ajax="route('hr.applications.data')" search-input="#application-search" status-filter="#application-status" mode="server" selectable :bulk-endpoint="route('hr.applications.bulk')" :bulk-actions="['reject' => 'Tolak terpilih', 'accept' => 'Terima & Tempatkan']" bulk-subject="pengajuan" />
</div>

<div class="modal fade" id="application-bulk-accept-modal" tabindex="-1" aria-labelledby="application-bulk-accept-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" method="POST" data-disable-on-submit data-bulk-endpoint="{{ route('hr.applications.bulk-accept') }}">
            @csrf
            <div data-bulk-selection></div>
            <div class="modal-header"><h2 class="modal-title fs-5" id="application-bulk-accept-title">Terima &amp; Tempatkan pengajuan terpilih</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p>Setiap pemohon memakai sub-bidang pilihannya. Kuota penuh akan dilewati dan dilaporkan.</p>
                <label class="form-label" for="bulk-supervisor">{{ __('terms.supervisor') }}</label><select class="form-select" id="bulk-supervisor" name="supervisor_id" required>@foreach($bulkSupervisors as $supervisor)<option value="{{ $supervisor->id }}">{{ $supervisor->user->name }} ({{ $supervisor->subdivision?->name ?? '—' }})</option>@endforeach</select>
                <label class="form-label mt-3" for="bulk-location">Lokasi presensi</label><select class="form-select" id="bulk-location" name="attendance_location_id" required>@foreach($bulkLocations as $location)<option value="{{ $location->id }}">{{ $location->name }}@if($location->subdivision) ({{ $location->subdivision->name }})@endif</option>@endforeach</select>
                <input type="hidden" name="use_requested_period" value="1">
                <div class="form-check mt-3"><input class="form-check-input" type="checkbox" value="0" id="bulk-custom-period" data-toggle-bulk-period><label class="form-check-label" for="bulk-custom-period">Gunakan satu periode untuk semua pengajuan</label></div>
                <div class="row g-3 mt-1" data-bulk-period-fields hidden><div class="col-md-6"><label class="form-label" for="bulk-start-date">Mulai</label><input class="form-control" id="bulk-start-date" type="date" name="start_date"></div><div class="col-md-6"><label class="form-label" for="bulk-end-date">Selesai</label><input class="form-control" id="bulk-end-date" type="date" name="end_date"></div></div>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Terima dan tempatkan terpilih</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="accept-application-modal" tabindex="-1" aria-labelledby="accept-application-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="accept-application-form" method="POST" data-supervisor-placeholder="{{ 'Pilih '.__('terms.supervisor_lower') }}" data-placement-options="{{ route('hr.placement-options') }}" data-action-template="{{ url('/sdmk/pengajuan/__ID__/terima') }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title fs-5" id="accept-application-title">Terima dan atur penempatan</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p>Pemohon dapat ditempatkan di sub-bidang lain jika pilihan awal penuh.</p>
                <div class="row g-3"><div class="col-md-6"><label class="form-label" for="accept-start">Tanggal mulai</label><input class="form-control" id="accept-start" name="start_date" type="date" required></div><div class="col-md-6"><label class="form-label" for="accept-end">Tanggal selesai</label><input class="form-control" id="accept-end" name="end_date" type="date" required></div></div>
                <label class="form-label mt-3" for="accept-subdivision">Sub-bidang penempatan</label><select class="form-select" id="accept-subdivision" name="subdivision_id" required></select>
                <label class="form-label mt-3" for="accept-supervisor">{{ __('terms.supervisor') }}</label><select class="form-select" id="accept-supervisor" name="supervisor_id" required></select>
                <label class="form-label mt-3" for="accept-location">Lokasi presensi</label><select class="form-select" id="accept-location" name="attendance_location_id" required></select>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Terima dan buat penempatan</button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('click', event => {
    const button = event.target.closest('[data-application-action="accept"]');
    if (!button) return;
    const modal = document.getElementById('accept-application-modal');
    const form = document.getElementById('accept-application-form');
    form.action = form.dataset.actionTemplate.replace('__ID__', button.dataset.applicationId);
    form.dataset.defaultSubdivision = button.dataset.defaultSubdivision;
    form.querySelector('[name=start_date]').value = button.dataset.start;
    form.querySelector('[name=end_date]').value = button.dataset.end;
    form.querySelector('[name=start_date]').dispatchEvent(new Event('change'));
    window.bootstrap.Modal.getOrCreateInstance(modal).show();
});

document.addEventListener('show.bs.modal', event => {
    if (event.target.id !== 'accept-application-modal') return;
    const form = document.getElementById('accept-application-form');
    form.querySelector('[name=start_date]').dispatchEvent(new Event('change'));
});
</script>
@endpush
