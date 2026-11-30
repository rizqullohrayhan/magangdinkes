@extends('layouts.app')
@section('title','Persetujuan Izin / Sakit')
@section('content')
<x-page-title title="Persetujuan Izin / Sakit" />
@php($columns=[['data'=>'intern_name','name'=>'intern_name','title'=>'Peserta'],['data'=>'type_label','name'=>'type','title'=>'Jenis'],['data'=>'period','name'=>'start_date','title'=>'Periode'],['data'=>'reason','name'=>'reason','title'=>'Alasan'],['data'=>'attachment','name'=>'attachment_path','title'=>'Lampiran'],['data'=>'status_badge','name'=>'status','title'=>'Status'],['data'=>'actions','name'=>'actions','title'=>'Keputusan']])
<div class="card p-3"><x-datatable id="supervisor-leaves-table" :columns="$columns" :ajax="route('sv.approvals.leaves.data')" mode="server" /></div>@endsection
