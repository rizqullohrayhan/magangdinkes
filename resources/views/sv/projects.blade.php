@extends('layouts.app')
@section('title', 'Project')
@section('content')
<x-page-title title="Project" />
@php
$headers = ['Project','Anggota','Progress'];
$rows = [['Dashboard Profil Kesehatan','4','62%'],['Digitalisasi Arsip Surat','2','35%'],['Survei Kepuasan Layanan','3','80%']];
@endphp
<div class="row row-cols-1 row-cols-md-2 g-3"><div class="card"><h3>Buat Project Baru</h3>
<form method="POST" action="{{ route('demo.save') }}" enctype="multipart/form-data">@csrf
<label class="form-label" for="nama_project">Nama project</label><input class="form-control" id="nama_project" type="text" name="nama_project" value="">
<label class="form-label" for="tenggat">Tenggat</label><input class="form-control" id="tenggat" type="date" name="tenggat" value="">
<label class="form-label" for="deskripsi">Deskripsi</label><textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
<label class="form-label" for="anggota">Anggota</label><select class="form-select" id="anggota" name="anggota"><option>Rayhan Pratama</option><option>Dewi Anggraini</option><option>Bagus Setiawan</option></select>
<div class="mt-3"><button class="btn btn-primary">Buat Project</button></div></form></div>
<div class="card"><h3>Daftar Project</h3><x-data-table :headers="$headers" :rows="$rows" /></div></div>
@endsection
