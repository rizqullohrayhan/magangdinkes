@extends('layouts.app')
@section('title','Papan Tugas')
@section('content')
<x-page-title title="Papan Tugas" sub="Semua kolom dapat dipilih. Perubahan selesai mengisi waktu completed_at." />
<div class="row g-3">@foreach($statuses as $status)<div class="col-md-6 col-xl-3"><div class="card h-100"><h3>{{ $status->label() }}</h3>
@forelse($tasks->where('status',$status) as $task)<div class="border rounded p-3 mb-3"><b>{{ $task->title }}</b><div class="small text-muted">{{ $task->assignee->intern->user->name }} · {{ $task->project->name }} · {{ $task->due_date?->format('d M Y') ?? 'Tanpa tenggat' }}</div><p class="my-2">{{ $task->description }}</p>
<form method="POST" action="{{ route('sv.board.move',$task) }}">@csrf @method('PUT')<label class="form-label">Pindahkan ke</label><select class="form-select mb-2" name="status">@foreach($statuses as $next)<option value="{{ $next->value }}" @selected($status===$next)>{{ $next->label() }}</option>@endforeach</select><label class="form-label">Progres</label><input class="form-control mb-2" type="number" name="progress" min="0" max="100" value="{{ $task->progress }}"><button class="btn btn-primary btn-sm">Simpan</button></form>
@foreach($task->comments as $comment)<div class="small border-top mt-2 pt-2"><b>{{ $comment->user->name }}</b>: {{ $comment->body }}</div>@endforeach
<form method="POST" action="{{ route('sv.board.comments.store',$task) }}" class="mt-2">@csrf<input class="form-control form-control-sm" name="body" placeholder="Komentar tugas" required><button class="btn btn-link btn-sm">Kirim komentar</button></form>
</div>@empty<p class="text-muted">Tidak ada tugas.</p>@endforelse</div></div>@endforeach</div>
@endsection
