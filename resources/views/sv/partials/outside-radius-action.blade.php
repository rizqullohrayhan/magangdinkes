@if ($a->check_in_photo)
    <a href="{{ route('sv.approvals.attendance-photo', [$a, 'in']) }}">Foto masuk</a>
@endif
@if ($a->check_out_photo)
    <a href="{{ route('sv.approvals.attendance-photo', [$a, 'out']) }}">Foto pulang</a>
@endif
<div class="d-flex gap-1 mt-2">
    <button type="button" class="btn btn-success btn-sm" data-decision="approve" data-action="{{ route('sv.approvals.attendance', $a) }}" data-method="POST" data-subject="Presensi #{{ $a->id }}" data-reason-field="note">Setujui</button>
    <button type="button" class="btn btn-danger btn-sm" data-decision="reject" data-action="{{ route('sv.approvals.attendance', $a) }}" data-method="POST" data-subject="Presensi #{{ $a->id }}" data-reason-field="note">Tolak</button>
</div>
