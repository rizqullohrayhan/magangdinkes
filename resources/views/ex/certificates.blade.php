@extends('layouts.app')
@section('title', 'Antrean Persetujuan Sertifikat')
@section('content')
<x-page-title title="Antrean Persetujuan Sertifikat" />
@php
$headers = ['Peserta','Bidang','Periode','Nilai','Aksi'];
$rows = [['Putri Maharani','Data & Informasi','Agu–Okt 2026','88.4',['decide'=>'Putri Maharani']],['Andika Saputra','P2P','Agu–Okt 2026','85.0',['decide'=>'Andika Saputra']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
