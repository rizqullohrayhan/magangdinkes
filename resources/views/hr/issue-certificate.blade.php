@extends('layouts.app')
@section('title', 'Unggah Sertifikat Final')
@section('content')
@php($replacing = $certificate->status === \App\Enums\CertificateStatus::ISSUED)
<x-page-title :title="$replacing ? 'Ganti Sertifikat Final' : 'Unggah Sertifikat Final'" :sub="$certificate->printed_name" />
<form class="card p-3" method="POST" enctype="multipart/form-data" action="{{ route('hr.certificates.issue', $certificate) }}">
    @csrf
    <label for="number" class="form-label">Nomor sertifikat</label>
    <input class="form-control" name="number" id="number" maxlength="100" required placeholder="400.7/123/102.1/2026"
        value="{{ old('number', $replacing ? $certificate->number : '400.14.5/######/102.5/' . ($certificate->issue_date ?? now())->format('Y')) }}">
    @error('number')<p class="text-danger">{{ $message }}</p>@enderror
    <label for="issue_date" class="form-label mt-3">Tanggal terbit</label>
    <input type="date" class="form-control" name="issue_date" id="issue_date" required value="{{ old('issue_date', $certificate->issue_date) }}">
    @error('issue_date')<p class="text-danger">{{ $message }}</p>@enderror
    <label for="final" class="form-label mt-3">Sertifikat bertanda tangan (PDF, maksimal 5 MB)</label>
    <input type="file" class="form-control" name="final" id="final" accept="application/pdf,.pdf" required>
    @error('final')<p class="text-danger">{{ $message }}</p>@enderror
    @if ($replacing)
        <label for="reason" class="form-label mt-3">Alasan penggantian</label>
        <textarea class="form-control" name="reason" id="reason" maxlength="2000" required>{{ old('reason') }}</textarea>
        @error('reason')<p class="text-danger">{{ $message }}</p>@enderror
    @endif
    <div class="mt-3">
        <a class="btn btn-outline-secondary" href="{{ route('hr.certificate-requests') }}">Kembali</a>
        <button class="btn btn-primary">{{ $replacing ? 'Simpan penggantian' : 'Terbitkan sertifikat' }}</button>
    </div>
</form>
@endsection
