@extends('layouts.app')
@section('title','Persetujuan Izin / Sakit')
@section('content')
<x-page-title title="Persetujuan Izin / Sakit" />
@php($columns=[['data'=>'intern_name','name'=>'intern_name','title'=>'Peserta'],['data'=>'type_label','name'=>'type','title'=>'Jenis','searchable'=>false],['data'=>'period','name'=>'start_date','title'=>'Periode','searchable'=>false],['data'=>'reason','name'=>'reason','title'=>'Alasan'],['data'=>'attachment','name'=>'attachment_path','title'=>'Lampiran','searchable'=>false,'orderable'=>false],['data'=>'status_badge','name'=>'status','title'=>'Status','searchable'=>false],['data'=>'actions','name'=>'actions','title'=>'Keputusan','searchable'=>false,'orderable'=>false]])
<div class="card p-3"><x-datatable id="supervisor-leaves-table" :columns="$columns" :ajax="route('sv.approvals.leaves.data')" mode="server" selectable :bulk-endpoint="route('sv.bulk.leaves')" :bulk-actions="['approve' => 'Setujui terpilih', 'reject' => 'Tolak terpilih']" bulk-subject="izin/sakit" /></div>@endsection
