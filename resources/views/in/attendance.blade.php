@extends('layouts.app')
@section('title', 'Presensi Hari Ini')
@section('content')
<x-page-title title="Presensi Hari Ini" />
@php
    $headers = ['Tanggal', 'Masuk', 'Pulang', 'Status', 'Lokasi'];
    $rows = [['Rab, 4 Nov', '07:49', '16:05', ['badge' => 'Hadir'], 'Dalam radius'], ['Sel, 3 Nov', '08:21', '16:02', ['badge' => 'Terlambat'], 'Dalam radius'], ['Jum, 30 Okt', '08:03', '15:58', ['badge' => 'Menunggu persetujuan'], 'Di luar radius (214 m)']];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3">
    <div class="card">
        <small style="color:var(--muted)">Waktu server</small>
        <div class="clock">{{ now()->format('H:i') }} WIB</div><div>{{ now()->translatedFormat('l, j F Y') }}</div>
        {{-- TODO: getUserMedia() untuk kamera, navigator.geolocation untuk koordinat; hitung jarak (Haversine) di SERVER terhadap lokasi presensi --}}
        <div class="cam mt-3">📷 Pratinjau kamera (foto wajib)</div>
        <div class="mt-3"><x-badge label="Dalam radius" /> <small>38 m dari lokasi presensi (radius 100 m)</small></div>
        <form class="mt-3" method="POST" action="{{ route('demo.save') }}">@csrf<button class="btn btn-primary" name="type" value="in">Presensi Masuk</button> <button class="btn btn-outline-secondary" name="type" value="out">Presensi Pulang</button></form>
    </div>
    <div class="card"><h3>Fase 2</h3><p><x-badge label="Penguncian perangkat · Segera hadir" /></p><p><x-badge label="Deteksi fake GPS · Segera hadir" /></p></div>
</div>
<div class="card mt-3"><h3>Riwayat Presensi</h3><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
