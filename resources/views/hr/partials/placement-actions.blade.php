@if ($placement->status !== \App\Enums\PlacementStatus::CANCELLED)
<button class="btn btn-outline-primary btn-sm" type="button" data-placement-action="edit" data-placement-id="{{ $placement->id }}" data-subdivision="{{ $placement->subdivision_id }}" data-start="{{ $placement->start_date->toDateString() }}" data-end="{{ $placement->end_date->toDateString() }}" data-supervisor="{{ $placement->supervisor_id }}" data-location="{{ $placement->attendance_location_id }}">Ubah</button>
@endif
@if ($placement->status === \App\Enums\PlacementStatus::ACTIVE)
    <details class="d-inline-block">
        <summary class="btn btn-outline-danger btn-sm">Batalkan</summary>
        <form method="POST" action="{{ route('hr.placements.cancel', $placement) }}" onsubmit="return confirm('Batalkan penempatan ini?')">
            @csrf
            <label class="form-label" for="cancel-reason-{{ $placement->id }}">Alasan pembatalan</label>
            <textarea id="cancel-reason-{{ $placement->id }}" class="form-control" name="cancellation_reason" maxlength="2000" required></textarea>
            <label class="form-label" for="cancel-date-{{ $placement->id }}">Tanggal efektif</label>
            <input id="cancel-date-{{ $placement->id }}" class="form-control" type="date" name="cancellation_effective_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
            <button class="btn btn-danger btn-sm mt-2">Konfirmasi pembatalan</button>
        </form>
    </details>
@endif

<a class="btn btn-outline-secondary btn-sm" href="{{ route('hr.applications.show', $placement->application_id) }}">Lihat kelompok</a>
