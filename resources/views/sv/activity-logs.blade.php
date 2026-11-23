@extends('layouts.app')
@section('title', 'Validasi Log Aktivitas')
@section('content')
<x-page-title title="Validasi Log Aktivitas" />
@php
$headers = ['Peserta','Tanggal','Kegiatan','Durasi','Aksi'];
$rows = [['Rayhan Pratama','3 Nov','Rapat koordinasi dan revisi ERD','7 jam',['decide'=>'Log Rayhan 3 Nov']],['Dewi Anggraini','4 Nov','Penyusunan kamus data','7 jam',['decide'=>'Log Dewi 4 Nov']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
