@extends('layouts.app')
@section('title', 'Unggah Surat Penerimaan')
@section('content')
@php($issued = $letter->status === \App\Enums\LetterStatus::ISSUED)
<x-page-title :title="$issued ? 'Ganti Surat Penerimaan' : 'Unggah Surat Bertanda Tangan'" :sub="$letter->application->tracking_code" />
@if ($letter->is_draft_stale)
    <div class="alert alert-warning">
        {{ $issued ? 'Penempatan telah berubah. Sesuaikan surat dan unggah PDF pengganti.' : 'Penempatan telah berubah. Pastikan PDF bertanda tangan sesuai dengan penempatan terbaru.' }}
    </div>
@endif
<form class="card p-3" method="POST" enctype="multipart/form-data" action="{{ route('hr.acceptance-letters.issue', $letter) }}">
    @csrf
    <label class="form-label" for="number">Nomor surat lengkap</label>
    <input class="form-control" id="number" name="number" maxlength="100" placeholder="400.7/123/102.1/2026"
        value="{{ old('number', $letter->number ?? '400.7/......../102.1/'.date('Y')) }}" required>
    @error('number')<p class="text-danger">{{ $message }}</p>@enderror

    <label class="form-label mt-3" for="letter_date">Tanggal surat</label>
    <input type="date" class="form-control" id="letter_date" name="letter_date" value="{{ old('letter_date', $letter->letter_date?->toDateString() ?? date('Y-m-d')) }}" required>
    @error('letter_date')<p class="text-danger">{{ $message }}</p>@enderror

    <label class="form-label mt-3" for="final">Surat bertanda tangan (PDF, maksimal 5 MB)</label>
    <input type="file" class="form-control" id="final" name="final" accept="application/pdf,.pdf" required>
    @error('final')<p class="text-danger">{{ $message }}</p>@enderror

    @if ($issued)
        <label class="form-label mt-3" for="reason">Alasan penggantian</label>
        <textarea class="form-control" id="reason" name="reason" maxlength="2000" rows="3" required>{{ old('reason') }}</textarea>
        @error('reason')<p class="text-danger">{{ $message }}</p>@enderror
    @endif
    <div class="mt-3">
        <a href="{{ route('hr.acceptance-letters.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <button class="btn btn-primary">{{ $issued ? 'Simpan penggantian' : 'Terbitkan surat' }}</button>
    </div>
</form>
@endsection
