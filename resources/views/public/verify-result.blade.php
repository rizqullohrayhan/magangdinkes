@extends('layouts.public')
@section('title', 'Verifikasi Sertifikat')
@section('content')
<main class="container py-5">
    <h1>Verifikasi Sertifikat</h1>
    @if ($cert)
        <div class="card p-4">
            <p>Status: <strong>{{ strtoupper($cert['status']) }}</strong></p>
            @if (array_key_exists('name', $cert))
                <p>Nama: {{ $cert['name'] }}</p>
                <p>Nomor: {{ $cert['number'] }}</p>
                <p>Bidang: {{ $cert['field'] }}</p>
                <p>Periode: {{ $cert['period'] }}</p>
            @endif
        </div>
    @else
        <div class="alert alert-warning">Sertifikat tidak ditemukan atau tidak berlaku.</div>
    @endif
</main>
@endsection
