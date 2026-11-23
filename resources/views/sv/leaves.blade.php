@extends('layouts.app')
@section('title', 'Izin / Sakit')
@section('content')
<x-page-title title="Izin / Sakit" />
@php
$headers = ['Peserta','Tanggal','Jenis','Lampiran','Aksi'];
$rows = [['Dewi Anggraini','6 Nov','Izin',['link'=>'surat-kampus.pdf'],['decide'=>'Dewi Anggraini']],['Bagus Setiawan','5 Nov','Sakit',['link'=>'surat-dokter.pdf'],['decide'=>'Bagus Setiawan']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
