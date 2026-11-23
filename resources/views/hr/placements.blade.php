@extends('layouts.app')
@section('title', 'Penempatan')
@section('content')
<x-page-title title="Penempatan" />
@php
$headers = ['Peserta','Bidang','Pembina'];
$rows = [['Rayhan Pratama','Data & Informasi','dr. Hendra'],['Nadia Putri','Pelayanan Kesehatan','dr. Sri']];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Atur Penempatan</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="peserta">Peserta</label><select class="form-select" id="peserta" name="peserta"><option>Aulia Rahma</option><option>Citra Lestari</option></select>
<label class="form-label" for="bidang">Bidang</label><select class="form-select" id="bidang" name="bidang"><option>Sekretariat</option><option>Pelayanan Kesehatan</option><option>Kesehatan Masyarakat</option><option>Pencegahan & Pengendalian Penyakit</option><option>Sumber Daya Kesehatan</option><option>Data & Informasi</option><option>Promosi Kesehatan</option></select>
<label class="form-label" for="pembina">Pembina</label><select class="form-select" id="pembina" name="pembina"><option>dr. Hendra Prasetyo</option><option>dr. Sri Wahyuni</option></select>
<label class="form-label" for="lokasi_presensi">Lokasi presensi</label><select class="form-select" id="lokasi_presensi" name="lokasi_presensi"><option>Kantor Dinkes Jatim</option></select>
<label class="form-label" for="mulai">Mulai</label><input class="form-control" id="mulai" type="date" name="mulai" value="">
<label class="form-label" for="selesai">Selesai</label><input class="form-control" id="selesai" type="date" name="selesai" value="">
<div class="mt-3"><button class="btn btn-primary">Simpan</button></div></form></div>
<div class="card"><h3>Penempatan Aktif</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
@endsection
