<section class="border-top mt-2 pt-2">
    <h5 class="h6">Tautan tugas</h5>
    @if ($taskOpen) @error('url')<p class="text-danger small">{{ $message }}</p>@enderror @endif
    <ul class="list-unstyled mb-2">
        @foreach ($task->links as $link)
            <li class="d-flex align-items-start gap-2 mb-1">
                <a class="text-break" href="{{ $link->url }}" target="_blank" rel="noopener noreferrer">
                    <span aria-hidden="true">&#128279;</span> {{ $link->label ?: $link->url }}
                </a>
                @if ($link->added_by === auth()->id())
                    <form method="POST" action="{{ route($routePrefix.'.tasks.links.destroy', [$task, $link]) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-link btn-sm text-danger p-0" aria-label="Hapus tautan {{ $link->label ?: $link->url }}">Hapus</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($task->links->count() < \App\Services\TaskLinkService::LIMIT)
        <form method="POST" action="{{ route($routePrefix.'.tasks.links.store', $task) }}" class="mb-2">
            @csrf
            <label class="form-label small" for="task-url-{{ $task->id }}">URL tautan</label>
            <input class="form-control form-control-sm" type="url" id="task-url-{{ $task->id }}" name="url" maxlength="2048" value="{{ $taskOpen && is_string(old('url')) ? old('url') : '' }}" required>
            <label class="form-label small mt-1" for="task-label-{{ $task->id }}">Label (opsional)</label>
            <input class="form-control form-control-sm" id="task-label-{{ $task->id }}" name="label" maxlength="255" value="{{ $taskOpen && is_string(old('label')) ? old('label') : '' }}">
            @if ($taskOpen) @error('label')<p class="text-danger small">{{ $message }}</p>@enderror @endif
            <button class="btn btn-outline-primary btn-sm mt-2">Tambah tautan</button>
        </form>
    @else
        <p class="small">Batas 10 tautan tercapai.</p>
    @endif
</section>
