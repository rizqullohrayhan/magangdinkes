@extends('layouts.app')
@section('title', 'Verifikasi Pengajuan')
@section('content')
<x-page-title title="Verifikasi Pengajuan" />
<form method="GET" class="card mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" name="status" id="status"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
        <div class="col-md-7"><label class="form-label" for="search">Cari nama, email, NIM/NIS, atau kode pelacakan</label><input class="form-control" id="search" name="search" value="{{ $filters['search'] ?? '' }}"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Cari</button></div>
    </div>
</form>
<div class="card table-responsive">
    <table class="table table-hover align-middle">
        <thead><tr><th>Pemohon</th><th>Institusi</th><th>Sub-bidang pilihan</th><th>Periode diminta</th><th>Kode</th><th>Status</th><th>Surat</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($applications as $application)
            <tr>
                <td><strong>{{ $application->full_name }}</strong><br><small>{{ $application->email }}</small></td>
                <td>{{ $application->institution_name }}</td>
                <td>{{ $application->preferredDivision?->name }} · {{ $application->preferredSubdivision?->name }}</td>
                <td>{{ $application->requested_start_date->format('d/m/Y') }} – {{ $application->requested_end_date->format('d/m/Y') }}</td>
                <td>{{ $application->tracking_code }}</td>
                <td><x-badge :status="$application->status" /></td>
                <td><a class="btn btn-outline-primary btn-sm" href="{{ route('hr.applications.cover-letter', $application) }}">Unduh PDF</a></td>
                <td>
                    @if($application->status === \App\Enums\ApplicationStatus::SUBMITTED)
                        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#accept-application-modal"
                            data-application-id="{{ $application->id }}" data-default-subdivision="{{ $application->preferred_subdivision_id }}"
                            data-start="{{ $application->requested_start_date->toDateString() }}" data-end="{{ $application->requested_end_date->toDateString() }}">Terima &amp; tempatkan</button>
                        <details class="mt-2"><summary class="text-danger">Tolak</summary>
                            <form class="mt-2" method="POST" action="{{ route('hr.applications.reject', $application) }}">@csrf
                                <label class="form-label" for="reason-{{ $application->id }}">Alasan penolakan</label>
                                <textarea class="form-control" id="reason-{{ $application->id }}" name="reason" minlength="5" maxlength="2000" required></textarea>
                                <button class="btn btn-danger btn-sm mt-2">Simpan penolakan</button>
                            </form>
                        </details>
                    @else
                        <span class="text-secondary">Diproses {{ $application->verified_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                    @endif
                </td>
            </tr>
            @if($application->status === \App\Enums\ApplicationStatus::REJECTED)
                <tr><td colspan="8"><strong>Alasan:</strong> {{ $application->rejection_reason }}</td></tr>
            @endif
        @empty
            <tr><td colspan="8" class="text-center">Belum ada pengajuan yang sesuai.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $applications->links() }}
</div>

<div class="modal fade" id="accept-application-modal" tabindex="-1" aria-labelledby="accept-application-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="accept-application-form" method="POST" data-placement-options="{{ route('hr.placement-options') }}" data-action-template="{{ url('/sdmk/pengajuan/__ID__/terima') }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title fs-5" id="accept-application-title">Terima dan atur penempatan</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p>Pemohon dapat ditempatkan di sub-bidang lain jika pilihan awal penuh.</p>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="accept-start">Tanggal mulai</label><input class="form-control" id="accept-start" name="start_date" type="date" required></div>
                    <div class="col-md-6"><label class="form-label" for="accept-end">Tanggal selesai</label><input class="form-control" id="accept-end" name="end_date" type="date" required></div>
                </div>
                <label class="form-label mt-3" for="accept-subdivision">Sub-bidang penempatan</label><select class="form-select" id="accept-subdivision" name="subdivision_id" required></select>
                <label class="form-label mt-3" for="accept-supervisor">Pembina</label><select class="form-select" id="accept-supervisor" name="supervisor_id" required></select>
                <label class="form-label mt-3" for="accept-location">Lokasi presensi</label><select class="form-select" id="accept-location" name="attendance_location_id" required></select>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Terima dan buat penempatan</button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('accept-application-modal')?.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget, form = document.getElementById('accept-application-form');
    form.action = form.dataset.actionTemplate.replace('__ID__', button.dataset.applicationId);
    form.dataset.defaultSubdivision = button.dataset.defaultSubdivision;
    form.querySelector('[name=start_date]').value = button.dataset.start;
    form.querySelector('[name=end_date]').value = button.dataset.end;
    form.querySelector('[name=start_date]').dispatchEvent(new Event('change'));
});
</script>
@endpush
