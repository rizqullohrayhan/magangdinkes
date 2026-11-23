@extends('layouts.app')
@section('title', 'Presensi di Luar Radius')
@section('content')
<x-page-title title="Presensi di Luar Radius" />
@php
$headers = ['Peserta','Waktu','Jarak','Foto','Aksi'];
$rows = [['Nadia Putri','5 Nov 07:58','214 m','📷',['decide'=>'Nadia Putri']],['Bagus Setiawan','4 Nov 08:07','156 m','📷',['decide'=>'Bagus Setiawan']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
