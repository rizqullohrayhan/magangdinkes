@php($letter = $application->acceptanceLetter)
<div class="d-flex gap-2 flex-wrap">
    @if ($letter)
        <a href="{{ route('hr.acceptance-letters.draft', $letter) }}" class="btn btn-outline-primary btn-sm">Unduh draft (.docx)</a>
        @if ($letter->status === \App\Enums\LetterStatus::ISSUED)
            <a href="{{ route('hr.acceptance-letters.final', $letter) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Lihat PDF final</a>
        @endif
    @endif
    @if (! $letter || $letter->status === \App\Enums\LetterStatus::DRAFT)
        <form method="POST" action="{{ route('hr.acceptance-letters.generate', $application) }}"
            @if ($letter) onsubmit="return confirm('Draft sistem akan ditimpa. Salinan yang sudah Anda edit di komputer tetap tersedia.')" @endif>
            @csrf
            <button class="btn btn-outline-secondary btn-sm">{{ $letter ? 'Buat ulang draft' : 'Buat draft' }}</button>
        </form>
    @endif
    @if ($letter)
        <a href="{{ route('hr.acceptance-letters.issue-form', $letter) }}" class="btn btn-primary btn-sm">
            {{ $letter->status === \App\Enums\LetterStatus::ISSUED ? 'Ganti PDF final' : 'Unggah surat bertanda tangan' }}
        </a>
    @endif
</div>
