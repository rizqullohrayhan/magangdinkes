@php
    $certificate = $placement->certificate;
    $status = $certificate?->status;
    $pending = $placement->certificateDraftRequest && ! $placement->certificateDraftRequest->error;
@endphp
<div class="d-flex flex-wrap gap-2">
    @if (! $pending && (! $certificate || $status === \App\Enums\CertificateStatus::REJECTED))
        <form method="POST" action="{{ route('hr.certificates.create', $placement) }}" data-disable-on-submit>
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">Buat Sertifikat</button>
        </form>
    @elseif ($status === \App\Enums\CertificateStatus::Draft)
        @if ($certificate->draft_path)
            <a class="btn btn-outline-primary btn-sm" href="{{ route('hr.certificates.draft', $certificate) }}" target="_blank" rel="noopener">Lihat draft</a>
            <a class="btn btn-primary btn-sm" href="{{ route('hr.certificates.issue-form', $certificate) }}">Unggah Sertifikat Final</a>
        @endif
        <form method="POST" action="{{ route('hr.certificates.regenerate', $certificate) }}" data-disable-on-submit>
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ $certificate->draft_path ? 'Buat Ulang Draft' : 'Buat Draft PDF' }}</button>
        </form>
    @elseif ($status === \App\Enums\CertificateStatus::ISSUED)
        @if ($certificate->file_path)
            <a class="btn btn-outline-primary btn-sm" href="{{ route('hr.certificates.download', $certificate) }}" target="_blank" rel="noopener">Lihat sertifikat final</a>
        @endif
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('hr.certificates.issue-form', $certificate) }}">Ganti PDF Final</a>
        <button type="button" class="btn btn-outline-danger btn-sm" data-decision="reject"
            data-action="{{ route('hr.certificates.revoke', $certificate) }}" data-decision-title="Cabut sertifikat {{ $certificate->number }}"
            data-reason-field="revocation_reason" data-reason-label="Alasan pencabutan (wajib)" data-submit-label="Cabut sertifikat">Cabut</button>
    @endif
</div>
