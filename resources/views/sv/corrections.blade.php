@extends('layouts.app')
@section('title', 'Koreksi Presensi')
@section('content')
<x-page-title title="Koreksi Presensi" />
@php
$headers = ['Peserta','Tanggal','Jenis','Alasan','Aksi'];
$rows = [['Rayhan Pratama','30 Okt','Salah lokasi','Titik GPS bergeser',['decide'=>'Rayhan Pratama']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
