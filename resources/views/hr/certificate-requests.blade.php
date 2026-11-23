@extends('layouts.app')
@section('title', 'Pengajuan Sertifikat')
@section('content')
<x-page-title title="Pengajuan Sertifikat" />
@php
$headers = ['Peserta','Bidang','Nilai akhir','Syarat','Aksi'];
$rows = [['Putri Maharani','Data & Informasi','88.4',['badge'=>'Lengkap'],['button'=>'Ajukan']],['Salsa Nabila','Sekretariat','-',['badge'=>'Perlu nilai dikunci'],'-']];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
