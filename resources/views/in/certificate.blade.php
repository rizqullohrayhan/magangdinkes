@extends('layouts.app')
@section('title', 'Sertifikat')
@section('content')
<x-page-title title="Sertifikat" />
@forelse ($certificates as $certificate)
    <div class="card mb-3 p-3">
        <h3>{{ $certificate->printed_name }}</h3>
        <div><x-badge :status="$certificate->status" /></div>
        @if ($certificate->status === \App\Enums\CertificateStatus::ISSUED)
            <p>{{ $certificate->number }}</p>
            @if ($certificate->file_path)
                <a class="btn btn-primary" href="{{ route('in.certificate.download', $certificate) }}" target="_blank" rel="noopener">Lihat sertifikat final</a>
            @endif
        @endif
    </div>
@empty
    <p>Sertifikat belum dibuat untuk penempatan Anda.</p>
@endforelse
@endsection
