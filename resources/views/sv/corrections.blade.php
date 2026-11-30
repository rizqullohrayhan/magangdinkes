@extends('layouts.app')
@section('title','Persetujuan Koreksi Presensi')
@section('content')
<x-page-title title="Koreksi Presensi" />
@php($columns=[['data'=>'intern_name','name'=>'intern_name','title'=>'Peserta'],['data'=>'attendance_date','name'=>'attendance.date','title'=>'Tanggal'],['data'=>'reason','name'=>'reason','title'=>'Alasan'],['data'=>'current_times','name'=>'attendance.check_in_at','title'=>'Waktu saat ini'],['data'=>'proposed_times','name'=>'proposed_check_in_at','title'=>'Usulan'],['data'=>'status_badge','name'=>'status','title'=>'Status'],['data'=>'actions','name'=>'actions','title'=>'Keputusan']])
<div class="card p-3"><x-datatable id="supervisor-corrections-table" :columns="$columns" :ajax="route('sv.approvals.corrections.data')" mode="server" /></div>@endsection
