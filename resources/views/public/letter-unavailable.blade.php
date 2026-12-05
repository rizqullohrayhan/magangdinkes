@extends('layouts.public')
@section('title', 'Surat Belum Tersedia')
@section('content')
<div class="container py-5">
    <div class="card p-4">
        <h1 class="h4">Berkas surat tidak ditemukan</h1>
        <p>Hubungi SDMK untuk mendapatkan bantuan.</p>
        <div><a href="{{ route('status') }}">Kembali ke cek status</a></div>
    </div>
</div>
@endsection
