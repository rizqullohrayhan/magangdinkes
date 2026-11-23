@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<x-page-title title="Pengaturan" />
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Aturan Presensi</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="ambang_kehadiran_minimal">Ambang kehadiran minimal (%)</label><input class="form-control" id="ambang_kehadiran_minimal" type="number" name="ambang_kehadiran_minimal" value="80">
<label class="form-label" for="jam_masuk">Jam masuk</label><input class="form-control" id="jam_masuk" type="time" name="jam_masuk" value="08:00">
<label class="form-label" for="toleransi_terlambat_menit">Toleransi terlambat (menit)</label><input class="form-control" id="toleransi_terlambat_menit" type="number" name="toleransi_terlambat_menit" value="15">
<label class="form-label" for="masa_simpan_foto_presensi_bulan">Masa simpan foto presensi (bulan)</label><input class="form-control" id="masa_simpan_foto_presensi_bulan" type="number" name="masa_simpan_foto_presensi_bulan" value="12">
<div class="mt-3"><button class="btn btn-primary">Simpan</button></div></form></div>
</div>
<div class="card mt-3"><h3>Fase 2</h3><p><x-badge label="Penguncian perangkat · Segera hadir" /> <x-badge label="Deteksi fake GPS · Segera hadir" /> <x-badge label="Peran pembimbing kampus · Segera hadir" /> <x-badge label="TTE tersertifikasi · Segera hadir" /></p></div>
@endsection
