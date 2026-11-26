@extends('layouts.app')
@section('title', 'Penempatan')
@section('content')
<x-page-title title="Penempatan Magang" />
<form method="GET" class="card mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
    <div class="col-md-7"><label class="form-label" for="search">Cari peserta atau kode pengajuan</label><input class="form-control" id="search" name="search" value="{{ $filters['search'] ?? '' }}"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Cari</button></div>
</div></form>
<div class="card table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>Peserta</th><th>Sub-bidang</th><th>Pembina</th><th>Lokasi presensi</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($placements as $placement)
        <tr>
            <td>{{ $placement->intern->user->name }}<br><small>{{ $placement->application->tracking_code }}</small></td>
            <td>{{ $placement->subdivision->division->name }} · {{ $placement->subdivision->name }}</td>
            <td>{{ $placement->supervisor->user->name }}</td>
            <td>{{ $placement->attendanceLocation->name }}</td>
            <td>{{ $placement->start_date->format('d/m/Y') }} – {{ $placement->end_date->format('d/m/Y') }}</td>
            <td><x-badge :status="$placement->status" /></td>
            <td class="text-nowrap">
                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#edit-placement-modal"
                    data-placement-id="{{ $placement->id }}" data-subdivision="{{ $placement->subdivision_id }}" data-start="{{ $placement->start_date->toDateString() }}" data-end="{{ $placement->end_date->toDateString() }}" data-supervisor="{{ $placement->supervisor_id }}" data-location="{{ $placement->attendance_location_id }}">Ubah</button>
                @if($placement->status === \App\Enums\PlacementStatus::ACTIVE)
                    <form class="d-inline" method="POST" action="{{ route('hr.placements.cancel', $placement) }}" onsubmit="return confirm('Batalkan penempatan ini?')">@csrf<button class="btn btn-outline-danger btn-sm">Batalkan</button></form>
                @endif
            </td>
        </tr>
    @empty<tr><td colspan="7" class="text-center">Belum ada data penempatan.</td></tr>@endforelse
    </tbody></table>{{ $placements->links() }}</div>

<div class="modal fade" id="edit-placement-modal" tabindex="-1" aria-labelledby="edit-placement-title" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="edit-placement-form" method="POST" data-placement-options="{{ $optionsUrl }}" data-action-template="{{ url('/sdmk/penempatan/__ID__') }}">
            @csrf @method('PUT')
            <div class="modal-header"><h2 class="modal-title fs-5" id="edit-placement-title">Ubah penempatan</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="row g-3"><div class="col-md-6"><label class="form-label" for="edit-start">Tanggal mulai</label><input class="form-control" id="edit-start" name="start_date" type="date" required></div><div class="col-md-6"><label class="form-label" for="edit-end">Tanggal selesai</label><input class="form-control" id="edit-end" name="end_date" type="date" required></div></div>
                <label class="form-label mt-3" for="edit-subdivision">Sub-bidang</label><select class="form-select" id="edit-subdivision" name="subdivision_id" required></select>
                <label class="form-label mt-3" for="edit-supervisor">Pembina</label><select class="form-select" id="edit-supervisor" name="supervisor_id" required></select>
                <label class="form-label mt-3" for="edit-location">Lokasi presensi</label><select class="form-select" id="edit-location" name="attendance_location_id" required></select>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan perubahan</button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('edit-placement-modal')?.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget, form = document.getElementById('edit-placement-form');
    form.action = form.dataset.actionTemplate.replace('__ID__', button.dataset.placementId);
    form.dataset.defaultSubdivision = button.dataset.subdivision;
    form.dataset.placementId = button.dataset.placementId;
    form.dataset.defaultSupervisor = button.dataset.supervisor;
    form.dataset.defaultLocation = button.dataset.location;
    form.querySelector('[name=start_date]').value = button.dataset.start;
    form.querySelector('[name=end_date]').value = button.dataset.end;
    form.querySelector('[name=start_date]').dispatchEvent(new Event('change'));
});
</script>
@endpush
