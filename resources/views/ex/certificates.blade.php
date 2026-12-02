@extends('layouts.app')
@section('title','Antrean Persetujuan Sertifikat')
@section('content')
<x-page-title title="Antrean Persetujuan Sertifikat" />
<div class="card p-3 mb-3"><label for="certificate-status">Status</label><select id="certificate-status" class="form-select"><option value="">Semua status</option>@foreach(\App\Enums\CertificateStatus::cases() as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select></div>
@php($columns=[['data'=>'printed_name','name'=>'printed_name','title'=>'Peserta','searchable'=>true,'orderable'=>true],['data'=>'division_name','name'=>'division_name','title'=>'Bidang','searchable'=>false,'orderable'=>false],['data'=>'subdivision_name','name'=>'subdivision_name','title'=>'Sub-bidang','searchable'=>false,'orderable'=>false],['data'=>'period','name'=>'period','title'=>'Periode','searchable'=>false,'orderable'=>false],['data'=>'number','name'=>'number','title'=>'Nomor','searchable'=>true,'orderable'=>true],['data'=>'status_badge','name'=>'status','title'=>'Status','searchable'=>false,'orderable'=>true],['data'=>'actions','name'=>'actions','title'=>'Keputusan','searchable'=>false,'orderable'=>false]])
<div class="card p-3"><x-datatable id="executive-certificates-table" :columns="$columns" :ajax="route('ex.certificates.data')" status-filter="#certificate-status" mode="server" /></div><p><x-badge label="Tanda tangan elektronik tersertifikasi: Segera hadir (fase 2)" /></p>
@endsection
