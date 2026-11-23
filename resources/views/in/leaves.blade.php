@extends('layouts.app')
@section('title', 'Izin / Sakit')
@section('content')
<x-page-title title="Izin / Sakit" />
@php
$headers = ['Tanggal','Jenis','Lampiran','Status'];
$rows = [['29 Okt','Sakit',['link'=>'surat-dokter.pdf'],['badge'=>'Disetujui']],['12 Okt','Izin',['link'=>'undangan.pdf'],['badge'=>'Ditolak']],['5 Nov','Izin','-',['badge'=>'Diajukan']]];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Ajukan Izin / Sakit</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="jenis">Jenis</label><select class="form-select" id="jenis" name="jenis"><option>Sakit</option><option>Izin</option></select>
<label class="form-label" for="mulai">Mulai</label><input class="form-control" id="mulai" type="date" name="mulai" value="">
<label class="form-label" for="selesai">Selesai</label><input class="form-control" id="selesai" type="date" name="selesai" value="">
<label class="form-label" for="alasan">Alasan</label><textarea class="form-control" id="alasan" name="alasan" rows="3"></textarea>
<label class="form-label" for="lampiran">Lampiran</label><input class="form-control" id="lampiran" type="file" name="lampiran" value="" accept=".pdf">
<div class="mt-3"><button class="btn btn-primary">Kirim</button></div></form></div>
<div class="card"><h3>Riwayat</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
@endsection
