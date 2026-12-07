@extends('layouts.app')
@section('title', 'Detail Pengajuan')
@section('content')
<x-page-title :title="'Pengajuan '.$application->tracking_code" :sub="$application->institution_name" />
@include('hr.partials.application-letter-details')
@if ($application->status === \App\Enums\ApplicationStatus::SUBMITTED)
    @include('hr.partials.application-member-decisions')
@else
    @include('hr.partials.application-results')
@endif
<a href="{{ route('hr.applications') }}" class="btn btn-outline-secondary mt-3">Kembali ke pengajuan</a>
@endsection

@push('scripts')
    <script src="{{ asset('js/group-placement.js') }}?v={{ filemtime(public_path('js/group-placement.js')) }}" defer></script>
@endpush
