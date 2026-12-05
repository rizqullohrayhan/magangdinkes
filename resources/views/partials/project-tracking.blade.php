@if ($project?->tracking_url)
    <a href="{{ $project->tracking_url }}" target="_blank" rel="noopener noreferrer"
        class="btn btn-outline-primary btn-sm mb-2">Buka tracking</a>
@endif
