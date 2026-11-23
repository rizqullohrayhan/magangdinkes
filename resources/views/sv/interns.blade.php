@extends('layouts.app')
@section('title', 'Peserta Bimbingan')
@section('content')
<x-page-title title="Peserta Bimbingan" />
@php
$headers = ['Peserta','Institusi','Kehadiran','Log','Status'];
$rows = [['Rayhan Pratama','UPN Veteran Jatim','92%','18',['badge'=>'Aktif']],['Dewi Anggraini','Universitas Airlangga','95%','21',['badge'=>'Aktif']],['Fajar Maulana','ITS','78%','14',['badge'=>'Perlu perhatian']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
@endsection
