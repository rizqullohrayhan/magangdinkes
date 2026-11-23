@extends('layouts.app')
@section('title', 'Log Aktivitas Harian')
@section('content')
<x-page-title title="Log Aktivitas Harian" />
@php
$headers = ['Tanggal','Kegiatan','Status'];
$rows = [['4 Nov','Validasi data kunjungan Puskesmas',['badge'=>'Disetujui']],['3 Nov','Rapat koordinasi dan revisi ERD',['badge'=>'Menunggu']],['30 Okt','Menyusun kamus data (catatan: lengkapi output)',['badge'=>'Ditolak']]];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Tambah Log</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="tanggal">Tanggal</label><input class="form-control" id="tanggal" type="date" name="tanggal" value="2026-11-05">
<label class="form-label" for="kegiatan">Kegiatan</label><textarea class="form-control" id="kegiatan" name="kegiatan" rows="3"></textarea>
<label class="form-label" for="durasi_jam">Durasi (jam)</label><input class="form-control" id="durasi_jam" type="number" name="durasi_jam" value="7">
<label class="form-label" for="output">Output</label><input class="form-control" id="output" type="text" name="output" value="">
<div class="mt-3"><button class="btn btn-primary">Simpan</button></div></form></div>
<div class="card"><h3>Daftar Log</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
@endsection
