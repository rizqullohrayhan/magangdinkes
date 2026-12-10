@extends('layouts.app')
@section('title', 'Surat Penerimaan')
@section('content')
<x-page-title title="Surat Penerimaan" />
@if ($missing)
    <div class="alert alert-warning">
        Lengkapi pengaturan surat sebelum membuat draft. {{ implode(', ', $missing) }}.
        <a class="alert-link" href="{{ route('hr.settings') }}">Buka pengaturan</a>
    </div>
@endif
<p>Unduh draft Word, sesuaikan dan tanda tangani di luar {{ config('app.name') }}, lalu unggah PDF final.</p>
<div class="card p-3">
    <label for="letter-search" class="form-label">Cari kode pengajuan atau institusi</label>
    <input id="letter-search" type="search" class="form-control mb-3">
    <x-datatable id="acceptance-letters" mode="server" :ajax="route('hr.acceptance-letters.data')" search-input="#letter-search" :columns="[
        ['data' => 'tracking_code', 'title' => 'Pengajuan'],
        ['data' => 'institution_name', 'title' => 'Institusi'],
        ['data' => 'accepted_count', 'title' => 'Anggota diterima'],
        ['data' => 'letter_status', 'title' => 'Status', 'orderable' => false, 'searchable' => false],
        ['data' => 'actions', 'title' => 'Aksi', 'orderable' => false, 'searchable' => false],
    ]" />
</div>
@endsection
