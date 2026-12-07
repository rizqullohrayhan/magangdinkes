@extends('layouts.app')
@section('title','Papan Tugas')
@section('content')
<x-page-title title="Papan Tugas" sub="Semua kolom dapat dipilih. Perubahan selesai mengisi waktu completed_at." />
@php
    $openTaskId = (string) session('open_task', '');
    $doneTasks = $tasks->where('status', \App\Enums\TaskStatus::DONE);
    $doneColumnOpen = $doneTasks->contains(fn ($task) => (string) $task->id === $openTaskId);
@endphp
<div class="d-flex gap-2 mb-3" role="group" aria-label="Kontrol kartu tugas">
    <button class="btn btn-sm btn-outline-primary" type="button" data-task-collapse-action="open">Buka semua</button>
    <button class="btn btn-sm btn-outline-secondary" type="button" data-task-collapse-action="close">Tutup semua</button>
</div>
<div class="row g-3">
    @foreach($statuses as $status)
        @php($statusTasks = $tasks->where('status', $status))
        @php($isDoneColumn = $status === \App\Enums\TaskStatus::DONE)
        @php($columnBodyId = 'task-column-'.$status->value)
        <div class="col-md-6 col-xl-3">
            <section class="card h-100">
                @if($isDoneColumn)
                    <h3 class="h5 mb-3">
                        <button class="btn btn-link text-decoration-none text-start p-0" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $columnBodyId }}" aria-expanded="{{ $doneColumnOpen ? 'true' : 'false' }}" aria-controls="{{ $columnBodyId }}">
                            {{ $status->label() }} ({{ $statusTasks->count() }})
                        </button>
                    </h3>
                    <div class="collapse {{ $doneColumnOpen ? 'show' : '' }}" id="{{ $columnBodyId }}">
                @else
                    <h3 class="h5 mb-3">{{ $status->label() }}</h3>
                @endif
                <div class="task-column-scroll" style="max-height:70vh;overflow-y:auto">
                    @forelse($statusTasks as $task)
                        @php($taskPanelId = 'task-card-'.$task->id)
                        @php($taskOpen = (string) $task->id === $openTaskId)
                        @php($overdue = $task->status !== \App\Enums\TaskStatus::DONE && $task->due_date?->endOfDay()->isPast())
                        <article class="border rounded p-3 mb-3">
                            <h4 class="h6 mb-2">
                                <button class="btn btn-link text-decoration-none text-start text-body p-0 w-100" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $taskPanelId }}" aria-expanded="{{ $taskOpen ? 'true' : 'false' }}" aria-controls="{{ $taskPanelId }}">
                                    <span class="d-block fw-semibold">{{ $task->title }}</span>
                                    <span class="d-block small text-muted">{{ $task->project->name }} · {{ $task->assignee->intern->user->name }} · Tenggat {{ $task->due_date?->format('d M Y') ?? 'Tanpa tenggat' }}</span>
                                    @if($overdue)<span class="badge text-bg-danger">Terlambat</span>@endif
                                    <span class="progress mt-2" role="progressbar" aria-label="Progres {{ $task->title }}" aria-valuenow="{{ $task->progress }}" aria-valuemin="0" aria-valuemax="100" style="height:6px"><span class="progress-bar" style="width:{{ $task->progress }}%"></span></span>
                                    <span class="small">Progres {{ $task->progress }}%</span>
                                    <span class="d-block small text-muted">{{ $task->links->count() }} tautan</span>
                                </button>
                            </h4>
                            <div class="collapse {{ $taskOpen ? 'show' : '' }}" id="{{ $taskPanelId }}" data-task-card-collapse>
                                <p class="mt-3">{{ $task->description }}</p>
                                @include('partials.project-tracking', ['project' => $task->project])
                                @include('partials.task-links', ['task' => $task, 'routePrefix' => 'sv', 'taskOpen' => $taskOpen])
                                <form method="POST" action="{{ route('sv.board.move', $task) }}">
                                    @csrf
                                    @method('PUT')
                                    <label class="form-label" for="task-status-{{ $task->id }}">Pindahkan ke</label>
                                    <select data-select2 id="task-status-{{ $task->id }}" class="form-select mb-2" name="status" aria-label="Status tugas">
                                        @foreach($statuses as $next)<option value="{{ $next->value }}" @selected($status === $next)>{{ $next->label() }}</option>@endforeach
                                    </select>
                                    <label class="form-label" for="task-progress-{{ $task->id }}">Progres</label>
                                    <input id="task-progress-{{ $task->id }}" class="form-control mb-2" type="number" name="progress" min="0" max="100" value="{{ $task->progress }}">
                                    <button class="btn btn-primary btn-sm">Simpan</button>
                                </form>
                                @foreach($task->comments as $comment)
                                    <div class="small border-top mt-2 pt-2"><b>{{ $comment->user->name }}</b>: {{ $comment->body }}</div>
                                @endforeach
                                <form method="POST" action="{{ route('sv.board.comments.store', $task) }}" class="mt-2">
                                    @csrf
                                    <label class="visually-hidden" for="task-comment-{{ $task->id }}">Komentar tugas</label>
                                    <input id="task-comment-{{ $task->id }}" class="form-control form-control-sm" name="body" placeholder="Komentar tugas" required>
                                    <button class="btn btn-link btn-sm">Kirim komentar</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="text-muted">Tidak ada tugas.</p>
                    @endforelse
                </div>
                @if($isDoneColumn)</div>@endif
            </section>
        </div>
    @endforeach
</div>
@endsection
