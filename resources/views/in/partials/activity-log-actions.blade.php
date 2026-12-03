@if (in_array($log->status, [\App\Enums\ActivityLogStatus::DRAFT, \App\Enums\ActivityLogStatus::REJECTED], true))
    <details><summary class="btn btn-sm btn-outline-primary">Ubah</summary>@include('in.partials.activity-log-form', ['log' => $log, 'placement' => $placement, 'tasks' => $tasks])</details>
    <form method="POST" action="{{ route('in.activity-logs.destroy', $log) }}" class="mt-1">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
@else
    <span class="text-muted">Sudah dikirim</span>
@endif
