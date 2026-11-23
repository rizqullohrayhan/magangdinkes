@extends('layouts.app')
@section('title', 'Sertifikat')
@section('content')
<x-page-title title="Sertifikat" />
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Status</h3>
    <div class="tl">@foreach (['Magang berjalan' => true, 'Laporan akhir disetujui' => false, 'Penilaian dikunci' => false, 'Pengajuan oleh SDMK' => false, 'Persetujuan pimpinan' => false, 'Sertifikat terbit' => false] as $s => $d)<div class="{{ $d ? 'd' : '' }}"><b>{{ $s }}</b></div>@endforeach</div>
    <button class="btn btn-outline-secondary" disabled>Unduh PDF (belum tersedia)</button> <x-badge label="Tanda tangan elektronik tersertifikasi · Segera hadir" />
</div><div class="card"><h3>Pratinjau Contoh</h3><div class="cert"><div class="eyebrow">Dinas Kesehatan Provinsi Jawa Timur</div><h2>Sertifikat Magang</h2><p>diberikan kepada</p><h3>Rayhan Pratama</h3><p style="color:var(--muted)">Bidang Data &amp; Informasi</p><small>SERT/DINKES/2026/xxxx · QR verifikasi publik di sini</small></div></div></div>
@endsection
