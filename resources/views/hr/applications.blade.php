@extends('layouts.app')
@section('title', 'Verifikasi Pengajuan')
@section('content')
<x-page-title title="Verifikasi Pengajuan" />
@php
$headers = ['Pemohon','Institusi','Bidang pilihan','Periode','Surat','Aksi'];
$rows = [['Aulia Rahma','Univ. Negeri Surabaya','Pelayanan Kesehatan','1 Des – 28 Feb',['link'=>'surat.pdf'],['decide'=>'Aulia Rahma','placement'=>'Pelayanan Kesehatan']],['Bima Pratama','Universitas Jember','Kesehatan Masyarakat (kuota penuh)','1 Des – 28 Feb',['link'=>'surat.pdf'],['decide'=>'Bima Pratama','placement'=>'Kesehatan Masyarakat']],['Citra Lestari','Poltekkes Surabaya','Promosi Kesehatan','15 Des – 15 Mar',['link'=>'surat.pdf'],['decide'=>'Citra Lestari','placement'=>'Promosi Kesehatan']]];
@endphp
<div class="card"><x-data-table :headers="$headers" :rows="$rows" /></div>
<small style="color:var(--muted)">Saat menyetujui, SDMK memilih bidang sesuai pilihan pemohon atau menentukan bidang lain; pemohon dengan kuota penuh tetap bisa diterima di bidang lain.</small>
@endsection
