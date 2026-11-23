@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<x-page-title title="Audit Log" />
@php
$headers = ['Waktu','Pengguna','Peran','Aksi','Objek'];
$rows = [['5 Nov 09:12','Sari Wulandari','hr_admin','Mengubah kuota','Data & Informasi'],['4 Nov 10:21','Sari Wulandari','hr_admin','Menolak pengajuan','Bima Pratama']];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
