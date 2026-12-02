@if ($certificate->status->value === 'requested')
<div class="d-flex gap-1">
    <button type="button" class="btn btn-sm btn-success" data-decision="approve" data-action="{{ route('ex.certificates.decide', $certificate) }}" data-method="POST" data-subject="Sertifikat #{{ $certificate->id }}" data-reason-field="rejection_reason">Setujui &amp; terbitkan</button>
    <button type="button" class="btn btn-sm btn-danger" data-decision="reject" data-action="{{ route('ex.certificates.decide', $certificate) }}" data-method="POST" data-subject="Sertifikat #{{ $certificate->id }}" data-reason-field="rejection_reason">Tolak</button>
</div>
@endif
