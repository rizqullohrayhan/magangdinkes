@extends('layouts.app')
@section('title','Pengajuan Sertifikat')
@section('content')
<x-page-title title="Pengajuan Sertifikat" />
<div class="card">
    <x-datatable id="certificate-requests-table" :columns="[['title' => 'Peserta'], ['title' => 'Bidang / Sub-bidang'], ['title' => 'Periode'], ['title' => 'Status'], ['title' => 'Aksi']]" mode="client">
        <tbody>
        @forelse($placements as $placement)
            @php($certificate = $placement->certificate)
            <tr>
                <td>{{ $placement->intern?->user?->name }}</td>
                <td>{{ $placement->subdivision?->division?->name }} / {{ $placement->subdivision?->name }}</td>
                <td>{{ $placement->start_date->format('d M Y') }}–{{ $placement->end_date->format('d M Y') }}</td>
                <td>
                    @if($certificate)
                        <x-badge :label="$certificate->status->label()" :color="$certificate->status->color()" />
                    @else
                        Belum diajukan
                    @endif
                </td>
                <td>
                    @if(!$certificate)
                        <form method="post" action="{{ route('hr.certificates.request', $placement) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary">Ajukan sertifikat</button>
                        </form>
                    @elseif($certificate->status->value === 'issued')
                        <form method="post" action="{{ route('hr.certificates.revoke', $certificate) }}">
                            @csrf
                            <input name="revocation_reason" required placeholder="Alasan pencabutan">
                            <button class="btn btn-sm btn-danger">Cabut</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center">Belum ada penempatan.</td></tr>
        @endforelse
        </tbody>
    </x-datatable>
</div>
@endsection
