@extends('layouts.app')
@section('title', 'Pengajuan Sertifikat')
@section('content')
<x-page-title title="Pengajuan Sertifikat" />
<div class="card mb-3 p-3">
    <label class="form-label" for="certificate-status-filter">Filter status</label>
    <select class="form-select" id="certificate-status-filter" style="max-width: 22rem">
        <option value="">Semua status</option>
        @foreach($statuses as $status)<option value="{{ $status->value }}" data-search-label="{{ $status->label() }}">{{ $status->label() }}</option>@endforeach
        <option value="not-requested" data-search-label="Belum diajukan">Belum diajukan</option>
    </select>
</div>
<div class="card">
    <x-datatable id="certificate-requests-table" :columns="[['title' => 'Peserta'], ['title' => 'Bidang / Sub-bidang'], ['title' => 'Periode'], ['title' => 'Status'], ['title' => 'Nomor sertifikat'], ['title' => 'Tanggal terbit'], ['title' => 'Aksi']]" mode="client" status-filter="#certificate-status-filter" status-column="3">
        <tbody>
        @foreach($placements as $placement)
            @php($certificate = $placement->certificate)
            <tr>
                <td>{{ $placement->intern?->user?->name }}</td>
                <td>{{ $placement->subdivision?->division?->name }} / {{ $placement->subdivision?->name }}</td>
                <td>{{ $placement->start_date->timezone(config('app.timezone'))->translatedFormat('d M Y') }}–{{ $placement->end_date->timezone(config('app.timezone'))->translatedFormat('d M Y') }}</td>
                <td data-search="{{ $certificate?->status->value ?? 'not-requested' }}">
                    @if($certificate)
                        <x-badge :status="$certificate->status" :title="$certificate->status->value === 'revoked' ? 'Alasan pencabutan: '.($certificate->revocation_reason ?? 'Tidak dicantumkan') : null" />
                        @if($certificate->status->value === 'approved' && !$certificate->file_path)<span class="badge text-bg-info" title="Muat ulang halaman untuk memeriksa kembali">Sedang diproses</span><small class="d-block">Muat ulang halaman untuk memperbarui.</small>@endif
                        @if($certificate->status->value === 'issued' && !$certificate->file_path)<span class="badge text-bg-warning">Berkas belum tersedia</span>@endif
                    @else
                        Belum diajukan
                    @endif
                </td>
                <td>{{ $certificate?->number ?? '—' }}</td>
                <td>{{ $certificate?->issued_at?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '—' }}</td>
                <td class="d-flex flex-wrap gap-1">
                    @if(!$certificate)
                        <form method="post" action="{{ route('hr.certificates.request', $placement) }}">@csrf<button class="btn btn-sm btn-primary">Ajukan sertifikat</button></form>
                    @elseif($certificate->status->value === 'issued')
                        @if($certificate->file_path)<a class="btn btn-sm btn-outline-primary" href="{{ route('hr.certificates.download', $certificate) }}">Unduh PDF</a>@endif
                        <form method="post" action="{{ route('hr.certificates.revoke', $certificate) }}">@csrf<input class="form-control form-control-sm mb-1" name="revocation_reason" required aria-label="Alasan pencabutan" placeholder="Alasan pencabutan"><button class="btn btn-sm btn-danger">Cabut</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </x-datatable>
</div>
@endsection
