@extends('layouts.app')
@section('title', 'Tugas Saya')
@section('content')
    <x-page-title title="Tugas Saya" sub="Perbarui progres dan kirim tugas untuk ditinjau pembina. Status selesai hanya dapat ditetapkan pembina." />
    <div class="row g-3">
        @foreach($statuses as $status)
        <div class="col-md-6 col-xl-3">
            <div class="card h-100">
                <h3>{{ $status->label() }}</h3>
                @forelse($tasks->where('status', $status) as $task)
                    <article class="border rounded p-3 mb-3">
                        <strong>{{ $task->title }}</strong>
                        <div class="small text-muted">
                            {{ $task->project?->name }} · Tenggat
                            {{ $task->due_date?->format('d M Y') ?? '—' }}
                        </div>
                        <p class="mt-2">
                            {{ $task->description }}
                        </p>
                        <div class="progress mb-2">
                            <div class="progress-bar" style="width:{{ $task->progress }}%">
                                {{ $task->progress }}%
                            </div>
                        </div>
                        @if($task->status !== \App\Enums\TaskStatus::DONE)
                            <form method="POST" action="{{ route('in.tasks.update', $task) }}">
                                @csrf 
                                @method('PUT')
                                <label class="form-label">Status</label>
                                <select class="form-select mb-2" name="status">
                                    @foreach($statuses->reject(fn($s) => $s === \App\Enums\TaskStatus::DONE) as $option)
                                        <option value="{{ $option->value }}" @selected($option === $task->status)>{{ $option->label() }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label">Progres</label>
                                <input class="form-control mb-2" type="number" name="progress" min="0" max="100" value="{{ $task->progress }}" required>
                                <label class="form-label">Komentar</label>
                                <textarea class="form-control mb-2" name="comment" rows="2"></textarea>
                                <button class="btn btn-primary btn-sm">Simpan</button>
                            </form>
                        @endif
                        @foreach($task->comments as $comment)
                            <div class="small border-top mt-2 pt-2">
                                <b>{{ $comment->user->name }}</b>: {{ $comment->body }}
                            </div>
                        @endforeach
                    </article>
                    @empty
                    <p class="text-muted">Tidak ada tugas.</p>
                @endforelse
            </div>
        </div>
        @endforeach
    </div>
@endsection