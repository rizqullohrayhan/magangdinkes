<div class="d-flex gap-1">
    <button type="button" class="btn btn-success btn-sm" data-decision="approve" data-action="{{ $route }}" data-method="POST" data-subject="{{ $id }}" data-reason-field="note">Setujui</button>
    <button type="button" class="btn btn-danger btn-sm" data-decision="reject" data-action="{{ $route }}" data-method="POST" data-subject="{{ $id }}" data-reason-field="note">Tolak</button>
</div>
