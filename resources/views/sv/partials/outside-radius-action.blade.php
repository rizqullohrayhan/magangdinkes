@if ($a->check_in_photo)
    <a href="{{ route('sv.approvals.attendance-photo', [$a, 'in']) }}">Foto masuk</a>
@endif
@if ($a->check_out_photo)
    <a href="{{ route('sv.approvals.attendance-photo', [$a, 'out']) }}">Foto pulang</a>
@endif
@foreach (['check_in' => 'Masuk', 'check_out' => 'Pulang'] as $kind => $label)
    @php
        $latitude = $a->{$kind.'_latitude'};
        $longitude = $a->{$kind.'_longitude'};
    @endphp
    @if ($latitude !== null && $longitude !== null)
        <div class="small">
            {{ $label }} {{ $latitude }}, {{ $longitude }}
            <a href="https://www.openstreetmap.org/?mlat={{ $latitude }}&amp;mlon={{ $longitude }}#map=17/{{ $latitude }}/{{ $longitude }}"
                target="_blank" rel="noopener noreferrer">OpenStreetMap</a>
        </div>
    @endif
@endforeach
<div class="d-flex gap-1 mt-2">
    <button type="button" class="btn btn-success btn-sm" data-decision="approve" data-action="{{ route('sv.approvals.attendance', $a) }}" data-method="POST" data-subject="Presensi #{{ $a->id }}" data-reason-field="note">Setujui</button>
    <button type="button" class="btn btn-danger btn-sm" data-decision="reject" data-action="{{ route('sv.approvals.attendance', $a) }}" data-method="POST" data-subject="Presensi #{{ $a->id }}" data-reason-field="note">Tolak</button>
</div>
