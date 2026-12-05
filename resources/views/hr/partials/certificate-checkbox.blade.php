@php
    $status = $placement->certificate?->status;
    $pending = $placement->certificateDraftRequest && ! $placement->certificateDraftRequest->error;
@endphp
<input type="checkbox" class="form-check-input" data-row-select value="{{ $placement->id }}"
    aria-label="Pilih {{ $placement->intern?->user?->name }}"
    @disabled($pending || ($status && $status !== \App\Enums\CertificateStatus::REJECTED))>
