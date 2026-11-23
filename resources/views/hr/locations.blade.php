@extends('layouts.app')
@section('title', 'Lokasi Presensi')
@section('content')
<x-page-title title="Lokasi Presensi" />
@php
$headers = ['Nama','Koordinat','Radius'];
$rows = [['Kantor Dinkes Jatim','-7.3187, 112.7343 (contoh)','100 m']];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Tambah / Ubah Lokasi</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="nama_lokasi">Nama lokasi</label><input class="form-control" id="nama_lokasi" type="text" name="nama_lokasi" value="">
<label class="form-label" for="latitude">Latitude</label><input class="form-control" id="latitude" type="text" name="latitude" value="">
<label class="form-label" for="longitude">Longitude</label><input class="form-control" id="longitude" type="text" name="longitude" value="">
<label class="form-label" for="rs">Radius: <b id="rv">100</b> m</label><input class="form-range" type="range" id="rs" name="radius" min="50" max="500" step="10" value="100">
<div class="mt-3"><button class="btn btn-primary">Simpan</button></div></form></div>
<div class="card"><h3>Daftar Lokasi</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
<div class="map mt-3"><div class="rad" id="rc"></div><div class="pin">📍</div></div><small style="color:var(--muted)">Peta placeholder: ganti Leaflet/Google Maps.</small>
@endsection
