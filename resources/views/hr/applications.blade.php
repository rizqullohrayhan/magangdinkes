@extends('layouts.app')
@section('title', 'Verifikasi Pengajuan')
@section('content')
    <x-page-title title="Verifikasi Pengajuan" />
    <div class="card mb-3 p-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label" for="application-status">Status</label><select data-select2
                    class="form-select" name="status" id="application-status">
                    <option value="">Semua status</option>@foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
                </select></div>
            <div class="col-md-8"><label class="form-label" for="application-search">Pencarian</label><input
                    class="form-control" id="application-search" type="search"
                    aria-label="Cari nama, email, NIM/NIS, atau kode pelacakan"
                    placeholder="Nama, email, NIM/NIS, atau kode pelacakan"></div>
        </div>
    </div>
    @php
        $columns = [
            ['data' => 'full_name', 'name' => 'full_name', 'title' => 'Pemohon', 'searchable' => true, 'orderable' => true],
            ['data' => 'email', 'name' => 'email', 'title' => 'Email', 'searchable' => true, 'orderable' => true],
            ['data' => 'student_number', 'name' => 'student_number', 'title' => 'NIM/NIS', 'searchable' => true, 'orderable' => true],
            ['data' => 'members_count', 'name' => 'members_count', 'title' => 'Jumlah anggota', 'searchable' => false, 'orderable' => true],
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
        <x-datatable id="applications-table" :columns="$columns" :ajax="route('hr.applications.data')"
            search-input="#application-search" status-filter="#application-status" mode="server" selectable
            :bulk-endpoint="route('hr.applications.bulk')" :bulk-actions="['reject' => 'Tolak terpilih', 'accept' => 'Terima & Tempatkan']" bulk-subject="pengajuan" />
    </div>

    <div class="modal fade" id="application-bulk-accept-modal" tabindex="-1" aria-labelledby="application-bulk-accept-title"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" method="POST" data-disable-on-submit
                data-bulk-endpoint="{{ route('hr.applications.bulk-accept') }}">
                @csrf
                <div data-bulk-selection></div>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="application-bulk-accept-title">Terima &amp; Tempatkan pengajuan
                        terpilih</h2><button class="btn-close" type="button" data-bs-dismiss="modal"
                        aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p>Semua anggota mengikuti sub-bidang pilihan pengajuan. Jika kuota kurang, seluruh pengajuan tersebut
                        dilewati.</p>
                    <label class="form-label" for="bulk-supervisor">{{ __('terms.supervisor') }}</label><select data-select2
                        class="form-select" id="bulk-supervisor"
                        data-ajax-url="{{ route('hr.lookups.application-supervisors') }}" name="supervisor_id"
                        required>@foreach($bulkSupervisors as $supervisor)
                            <option value="{{ $supervisor->id }}">{{ $supervisor->user->name }}
                        ({{ $supervisor->subdivision?->name ?? '-' }})</option>@endforeach
                    </select>
                    <label class="form-label mt-3" for="bulk-location">Lokasi presensi</label><select data-select2
                        class="form-select" id="bulk-location" name="attendance_location_id"
                        required>@foreach($bulkLocations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}@if($location->subdivision)
                        ({{ $location->subdivision->name }})@endif</option>@endforeach
                    </select>
                    <input type="hidden" name="use_requested_period" value="1">
                    <div class="form-check mt-3"><input class="form-check-input" type="checkbox" value="0"
                            id="bulk-custom-period" data-toggle-bulk-period><label class="form-check-label"
                            for="bulk-custom-period">Gunakan satu periode untuk semua pengajuan</label></div>
                    <fieldset class="row g-3 mt-1" data-bulk-period-fields hidden disabled>
                        <div class="col-md-6"><label class="form-label" for="bulk-start-date">Mulai</label><input
                                class="form-control" id="bulk-start-date" type="date" name="start_date"></div>
                        <div class="col-md-6"><label class="form-label" for="bulk-end-date">Selesai</label><input
                                class="form-control" id="bulk-end-date" type="date" name="end_date"></div>
                    </fieldset>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button"
                        data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Terima dan
                        tempatkan terpilih</button></div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="application-summary-modal" tabindex="-1" aria-labelledby="application-summary-title"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="application-summary-title" class="modal-title fs-5">Detail kelompok</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" data-summary-content aria-live="polite"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('application-summary-modal');
            const content = modal.querySelector('[data-summary-content]');
            let pending;
            document.addEventListener('click', async event => {
                const button = event.target.closest('[data-application-summary]');
                if (!button) return;
                pending?.abort();
                const request = new AbortController();
                pending = request;
                content.textContent = 'Memuat detail kelompok...';
                bootstrap.Modal.getOrCreateInstance(modal).show();
                try {
                    const response = await fetch(button.dataset.applicationSummary, { signal: request.signal });
                    if (!response.ok || response.redirected) throw new Error('Gagal memuat detail kelompok');
                    const html = await response.text();
                    if (request === pending) content.innerHTML = html;
                } catch (error) {
                    if (request === pending && error.name !== 'AbortError') {
                        content.textContent = 'Detail kelompok gagal dimuat.';
                    }
                }
            });
            modal.addEventListener('hidden.bs.modal', () => pending?.abort());
        })();
    </script>
@endpush
