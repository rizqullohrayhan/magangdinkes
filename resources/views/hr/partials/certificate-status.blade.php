@if ($placement->certificate)
    <x-badge :status="$placement->certificate->status" />
@elseif (! $placement->certificateDraftRequest)
    <x-badge label="Belum dibuat" color="secondary" />
@endif
@if (! $readOnly && $placement->certificateDraftRequest)
    @if ($placement->certificateDraftRequest->error)
        <span class="d-block small text-danger">{{ $placement->certificateDraftRequest->error }}</span>
    @else
        <span class="badge text-bg-info" data-draft-processing>Sedang diproses</span>
    @endif
@endif
