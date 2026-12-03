{{-- @dd($placement) --}}
<form method="POST" action="{{ $log ? route('in.activity-logs.update', $log) : route('in.activity-logs.store') }}"
    class="row g-3">
    @csrf 
    @if($log)
        @method('PUT')
    @endif
    <div class="col-md-3">
        <label class="form-label">Tanggal</label>
        <input class="form-control" type="date" name="date" value="{{ old('date', $log?->date?->toDateString()) }}" min="{{ $placement->start_date->toDateString() }}" max="{{ $placement->end_date->toDateString() }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Mulai</label>
        <input class="form-control" type="time" name="start_time" value="{{ old('start_time', $log?->start_time ? substr($log->start_time, 0, 5) : '') }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Selesai</label>
        <input class="form-control" type="time" name="end_time" value="{{ old('end_time', $log?->end_time ? substr($log->end_time, 0, 5) : '') }}" required>
    </div>
    <div class="col-md-5">
        <label class="form-label">Tautkan tugas (opsional)</label>
        <select class="form-select" name="task_id">
            <option value="">Tanpa tugas</option>
            @foreach($tasks as $task)
                <option value="{{ $task->id }}" @selected((string) old('task_id', $log?->task_id) === (string) $task->id)>
                    {{ $task->title }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Uraian kegiatan</label>
        <textarea class="form-control" name="description" rows="3" required>{{ old('description', $log?->description) }}</textarea>
    </div>
    <div class="col-12">
        <button class="btn btn-outline-secondary" name="submit" value="0">Simpan Draf</button>
        <button class="btn btn-primary" name="submit" value="1">Ajukan</button>
    </div>
</form>