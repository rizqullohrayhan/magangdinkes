@extends('layouts.app')
@section('title','Sertifikat')
@section('content')
<x-page-title title="Sertifikat" />
@forelse($certificates as $certificate)<div class="card mb-3"><h3>{{ $certificate->printed_name }}</h3><p>Status: <x-badge :label="$certificate->status->label()" :color="$certificate->status->color()" /></p><p>{{ $certificate->number ?? 'Nomor terbit setelah persetujuan pimpinan' }}</p>@if($certificate->status->value==='issued')<a class="btn btn-primary" href="{{ route('in.certificate.download',$certificate) }}">Unduh PDF</a><a class="btn btn-outline-secondary" href="{{ route('certificate.verify.code',$certificate->verification_code) }}">Verifikasi publik</a>@endif <x-badge label="Tanda tangan elektronik tersertifikasi: Segera hadir (fase 2)" /></div>@empty<p>Sertifikat belum diajukan untuk penempatan Anda.</p>@endforelse
@endsection
