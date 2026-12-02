@extends('layouts.app')
@section('title','Persetujuan Presensi Luar Radius')
@section('content')
<x-page-title title="Presensi di Luar Radius" />
@php($columns=[['data'=>'intern_name','name'=>'intern_name','title'=>'Peserta'],['data'=>'date','name'=>'date','title'=>'Tanggal'],['data'=>'check_in_at','name'=>'check_in_at','title'=>'Jam','searchable'=>false],['data'=>'check_in_distance_m','name'=>'check_in_distance_m','title'=>'Jarak','searchable'=>false],['data'=>'radius_snapshot_m','name'=>'radius_snapshot_m','title'=>'Radius','searchable'=>false],['data'=>'location_name','name'=>'location_name','title'=>'Lokasi'],['data'=>'approval_status_badge','name'=>'approval_status','title'=>'Status','searchable'=>false],['data'=>'actions','name'=>'actions','title'=>'Foto / Keputusan','searchable'=>false,'orderable'=>false]])
<div class="card p-3"><x-datatable id="supervisor-outside-radius-table" :columns="$columns" :ajax="route('sv.approvals.outside-radius.data')" mode="server" selectable :bulk-endpoint="route('sv.bulk.outside-radius')" :bulk-actions="['approve' => 'Setujui terpilih', 'reject' => 'Tolak terpilih']" bulk-subject="presensi" /></div>@endsection
