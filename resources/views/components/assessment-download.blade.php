@props(['evaluation', 'placement', 'prefix'])
<div class="mb-2">
    @if($placement->status === \App\Enums\PlacementStatus::CANCELLED)
        <small>Formulir dan logbook tidak tersedia karena penempatan dibatalkan.</small>
    @elseif($evaluation?->locked_at)
        <a class="btn btn-outline-primary btn-sm" href="{{ route($prefix.'.evaluations.download', $evaluation) }}">Unduh Formulir Penilaian (PDF)</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route($prefix.'.logbook.download', $evaluation) }}">Unduh Logbook (Word)</a>
    @else
        <button type="button" class="btn btn-outline-primary btn-sm" disabled>Unduh Formulir Penilaian (PDF)</button>
        <button type="button" class="btn btn-outline-primary btn-sm" disabled>Unduh Logbook (Word)</button>
        <small>Tersedia setelah nilai dikunci</small>
    @endif
</div>
