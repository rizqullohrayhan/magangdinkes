@extends('layouts.app')
@section('title','Izin / Sakit')
@section('content')
<x-page-title title="Izin / Sakit" sub="Rentang izin harus berada di periode penempatan {{ $placement->start_date->format('d M Y') }}–{{ $placement->end_date->format('d M Y') }}." />
<div class="card mb-3"><h3>Ajukan Izin / Sakit</h3><form method="POST" action="{{ route('in.leaves.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
<div class="col-md-4"><label class="form-label">Jenis</label><select class="form-select" name="type" required>@foreach($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Tanggal mulai</label><input class="form-control" type="date" name="start_date" min="{{ $placement->start_date->toDateString() }}" max="{{ $placement->end_date->toDateString() }}" required></div>
<div class="col-md-4"><label class="form-label">Tanggal selesai</label><input class="form-control" type="date" name="end_date" min="{{ $placement->start_date->toDateString() }}" max="{{ $placement->end_date->toDateString() }}" required></div>
<div class="col-12"><label class="form-label">Alasan</label><textarea class="form-control" name="reason" rows="3" required></textarea></div>
<div class="col-md-8"><label class="form-label">Lampiran (PDF/JPG/PNG, maks. 2 MB)</label><input class="form-control" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" required></div><div class="col-12"><button class="btn btn-primary">Kirim Pengajuan</button></div></form>
@foreach(['start_date','end_date','attachment'] as $field)@error($field)<div class="text-danger">{{ $message }}</div>@enderror @endforeach</div>
<div class="card"><h3>Riwayat</h3><div class="table-responsive"><table class="table"><thead><tr><th>Periode</th><th>Jenis</th><th>Alasan</th><th>Lampiran</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
@forelse($leaves as $leave)<tr><td>{{ $leave->start_date->format('d M Y') }}–{{ $leave->end_date->format('d M Y') }}</td><td>{{ $leave->type->label() }}</td><td>{{ $leave->reason }}</td><td><a href="{{ route('in.leaves.attachment',$leave) }}">Unduh</a></td><td><x-badge :label="$leave->status->label()" :color="$leave->status->color()" /></td><td>{{ $leave->note ?? '—' }}</td></tr>@empty<tr><td colspan="6">Belum ada pengajuan.</td></tr>@endforelse
</tbody></table></div>{{ $leaves->links() }}</div>
@endsection
