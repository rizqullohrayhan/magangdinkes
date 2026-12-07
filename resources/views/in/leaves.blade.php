@extends('layouts.app')
@section('title', 'Izin / Sakit')
@section('content')
<x-page-title title="Izin / Sakit"
    sub="Rentang izin harus berada di periode penempatan {{ $placement->start_date->format('d M Y') }}â€“{{ $placement->end_date->format('d M Y') }}." />
<div class="card mb-3">
    <h3>Ajukan Izin / Sakit</h3>
    <form method="POST" action="{{ route('in.leaves.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
        <div class="col-md-4"><label class="form-label">Jenis</label><select data-select2 class="form-select" name="type"
                required>@foreach($types as $type)
                <option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label">Tanggal mulai</label><input class="form-control" type="date"
                name="start_date" min="{{ $placement->start_date->toDateString() }}"
                max="{{ $placement->end_date->toDateString() }}" required></div>
        <div class="col-md-4"><label class="form-label">Tanggal selesai</label><input class="form-control" type="date"
                name="end_date" min="{{ $placement->start_date->toDateString() }}"
                max="{{ $placement->end_date->toDateString() }}" required></div>
        <div class="col-12"><label class="form-label">Alasan</label><textarea class="form-control" name="reason"
                rows="3" required></textarea></div>
        <div class="col-md-8"><label class="form-label">Lampiran (PDF/JPG/PNG, maks. 2 MB)</label><input
                class="form-control" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" required></div>
        <div class="col-12"><button class="btn btn-primary">Kirim Pengajuan</button></div>
    </form>
    @foreach(['start_date', 'end_date', 'attachment'] as $field)@error($field)
    <div class="text-danger">{{ $message }}</div>@enderror @endforeach
</div>
@php($columns = [['data' => 'period', 'name' => 'start_date', 'title' => 'Periode'], ['data' => 'type_label', 'name' => 'type', 'title' => 'Jenis'], ['data' => 'reason', 'name' => 'reason', 'title' => 'Alasan'], ['data' => 'attachment', 'name' => 'attachment_path', 'title' => 'Lampiran'], ['data' => 'status_badge', 'name' => 'status', 'title' => 'Status'], ['data' => 'note', 'name' => 'note', 'title' => 'Catatan']])
<div class="card p-3">
    <h3>Riwayat</h3><x-datatable id="intern-leaves-table" :columns="$columns" :ajax="route('in.leaves.data')"
        mode="server" />
</div>@endsection