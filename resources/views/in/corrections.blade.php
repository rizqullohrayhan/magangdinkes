@extends('layouts.app')
@section('title', 'Koreksi Presensi')
@section('content')
<x-page-title title="Koreksi Presensi" />
@php
$headers = ['Tanggal','Jenis','Status'];
$rows = [['30 Okt','Salah lokasi',['badge'=>'Menunggu']],['20 Okt','Lupa presensi pulang',['badge'=>'Disetujui']]];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Ajukan Koreksi</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="tanggal">Tanggal</label><input class="form-control" id="tanggal" type="date" name="tanggal" value="">
<label class="form-label" for="jenis_koreksi">Jenis koreksi</label><select class="form-select" id="jenis_koreksi" name="jenis_koreksi"><option>Lupa presensi masuk</option><option>Lupa presensi pulang</option><option>Salah lokasi</option></select>
<label class="form-label" for="jam_seharusnya">Jam seharusnya</label><input class="form-control" id="jam_seharusnya" type="time" name="jam_seharusnya" value="">
<label class="form-label" for="alasan">Alasan</label><textarea class="form-control" id="alasan" name="alasan" rows="3"></textarea>
<div class="mt-3"><button class="btn btn-primary">Kirim</button></div></form></div>
<div class="card"><h3>Riwayat</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
@endsection
