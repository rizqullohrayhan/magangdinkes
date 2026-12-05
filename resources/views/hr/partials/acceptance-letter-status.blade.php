@if ($letter = $application->acceptanceLetter)
    <x-badge :status="$letter->status" />
    @if ($letter->is_draft_stale)
        @if ($letter->status === \App\Enums\LetterStatus::DRAFT)
            <x-badge label="Draft perlu dibuat ulang" color="warning" />
        @else
            <x-badge label="Surat final perlu diganti" color="warning" />
        @endif
    @endif
@else
    <x-badge label="Draft belum tersedia" color="secondary" />
@endif
