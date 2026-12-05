<button class="btn btn-outline-primary btn-sm" type="button" data-placement-action="edit" data-placement-id="{{ $placement->id }}" data-subdivision="{{ $placement->subdivision_id }}" data-start="{{ $placement->start_date->toDateString() }}" data-end="{{ $placement->end_date->toDateString() }}" data-supervisor="{{ $placement->supervisor_id }}" data-location="{{ $placement->attendance_location_id }}">Ubah</button>
@if ($placement->status === \App\Enums\PlacementStatus::ACTIVE)
    <form class="d-inline" method="POST" action="{{ route('hr.placements.cancel', $placement) }}" onsubmit="return confirm('Batalkan penempatan ini?')">@csrf<button class="btn btn-outline-danger btn-sm">Batalkan</button></form>
@endif

<a class="btn btn-outline-secondary btn-sm" href="{{ route('hr.applications.show', $placement->application_id) }}">Lihat kelompok</a>
