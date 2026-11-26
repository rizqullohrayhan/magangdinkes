@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<x-page-title title="Audit Log" />
<form method="GET" class="card mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label" for="user_id">Pengguna</label><select class="form-select" id="user_id" name="user_id"><option value="">Semua pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(($filters['user_id'] ?? null) == $user->id)>{{ $user->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="from">Dari tanggal</label><input class="form-control" id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="col-md-3"><label class="form-label" for="to">Sampai tanggal</label><input class="form-control" id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    </div>
</form>
<div class="card table-responsive"><table class="table align-middle"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>ID Rekaman</th><th>Alamat IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td><td>{{ $log->user?->name ?? 'Sistem' }}</td><td>{{ $log->action }}</td><td>{{ $log->table_name }}</td><td>{{ $log->record_id ?? '—' }}</td><td>{{ $log->ip_address ?? '—' }}</td></tr>
@empty<tr><td colspan="6" class="text-center">Belum ada catatan audit.</td></tr>@endforelse
</tbody></table>{{ $logs->withQueryString()->links() }}</div>
@endsection
