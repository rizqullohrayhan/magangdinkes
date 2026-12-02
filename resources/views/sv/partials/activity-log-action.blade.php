<div class="d-flex gap-1">
    <button type="button" class="btn btn-success btn-sm" data-decision="approve" data-action="{{ route('sv.activity-logs.decision', $log) }}" data-method="POST" data-subject="Log #{{ $log->id }}" data-reason-field="note">Setujui</button>
    <button type="button" class="btn btn-danger btn-sm" data-decision="reject" data-action="{{ route('sv.activity-logs.decision', $log) }}" data-method="POST" data-subject="Log #{{ $log->id }}" data-reason-field="note">Tolak</button>
</div>
