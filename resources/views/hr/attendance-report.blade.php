@extends('layouts.app')
@section('title', 'Rekap Kehadiran')
@section('content')
<x-page-title title="Rekap Kehadiran" />
@php
$headers = ['Peserta','Hadir','Terlambat','Izin/Sakit','Alpa','Kehadiran'];
$rows = [['Rayhan Pratama',21,2,2,0,['badge'=>'Hadir 92%']],['Dewi Anggraini',22,1,1,0,['badge'=>'Hadir 95%']],['Fajar Maulana',15,3,2,4,['badge'=>'Alpa 78%']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
<small style="color:var(--muted)">Ambang minimal mengikuti Pengaturan (attendance_threshold).</small>
@endsection
