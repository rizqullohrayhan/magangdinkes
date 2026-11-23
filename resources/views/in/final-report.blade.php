@extends('layouts.app')
@section('title', 'Laporan Akhir')
@section('content')
<x-page-title title="Laporan Akhir" />
@php
$headers = ['Versi','File','Tanggal','Status'];
$rows = [['v2','Laporan_Akhir_v2.pdf','3 Nov',['badge'=>'Menunggu review']],['v1','Laporan_Akhir_v1.pdf','28 Okt',['badge'=>'Perlu revisi']]];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Unggah Versi Baru</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="file_laporan_pdf">File laporan (PDF)</label><input class="form-control" id="file_laporan_pdf" type="file" name="file_laporan_pdf" value="" accept=".pdf">
<label class="form-label" for="catatan_perubahan">Catatan perubahan</label><textarea class="form-control" id="catatan_perubahan" name="catatan_perubahan" rows="3"></textarea>
<div class="mt-3"><button class="btn btn-primary">Unggah</button></div></form></div>
<div class="card"><h3>Riwayat Versi</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
<div class="card mt-3" style="background:var(--yellow-t)"><b>Catatan revisi pembina (v1)</b><p style="margin:4px 0 0">Tambahkan bab evaluasi dan lampiran tangkapan layar sistem.</p></div>
@endsection
