@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
@php $h = $hero; $fields = $divisionQuotas; @endphp
<section class="hero">
    <div class="eyebrow">{{ $h[0] }}</div>
    <h2>{{ $h[1] }}<em>{{ $h[2] }}</em></h2>
    <p>{{ $h[3] }}</p>
</section>
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
    @foreach ($stats as $s)
        <x-stat-card :icon="$s[0]" :label="$s[1]" :value="$s[2]" :sub="$s[3]" :tone="$s[4]" />
    @endforeach
</div>
@foreach ($acceptanceLetters as $letter)
    <div class="card p-3 mt-3">
        <div>{{ $letter->application->tracking_code }}</div>
        <div><a class="btn btn-outline-primary mt-2" href="{{ route('in.acceptance-letters.final', $letter) }}" target="_blank" rel="noopener">Lihat surat penerimaan</a></div>
    </div>
@endforeach
@if ($role === 'intern' && $internSummary)
    <a class="btn btn-outline-primary mt-3" href="{{ route('in.placements.history') }}">Riwayat penempatan</a>
    @if (!$internSummary['placement'])
        <div class="alert alert-info mt-3">
            Akun Anda belum memiliki penempatan aktif. Data presensi, tugas, dan laporan akan tampil setelah penempatan ditetapkan.
            <a class="alert-link" href="{{ route('apply') }}">Ajukan magang lagi</a>
        </div>
    @else
        <div class="card mt-3">
            <h3>Status Magang</h3>
            <p>
                {{ $internSummary['placement']->subdivision->division->name }} · 
                {{ $internSummary['placement']->subdivision->name }} · 
                {{ $internSummary['placement']->start_date->translatedFormat('j M Y') }}–
                {{ $internSummary['placement']->end_date->translatedFormat('j M Y') }}
            </p>
            <p>
                Persentase kehadiran: <strong>{{ $internSummary['percentage'] }}%</strong>
            </p>
            <div class="d-flex flex-wrap gap-3">
                <span>Hadir: {{ $internSummary['attendance']['present'] }}</span>
                <span>Terlambat: {{ $internSummary['attendance']['late'] }}</span>
                <span>Izin: {{ $internSummary['attendance']['permission'] }}</span>
                <span>Sakit: {{ $internSummary['attendance']['sick'] }}</span>
                <span>Alpa: {{ $internSummary['attendance']['absent'] }}</span>
            </div>
        </div>
        <div class="card mt-3">
            <h3>Tugas Terdekat</h3>
            @forelse($internSummary['upcomingTasks'] as $task)
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>{{ $task->title }}</span>
                    <span>{{ $task->due_date->translatedFormat('j M Y') }}</span>
                </div>
            @empty
                <p>Tidak ada tugas dengan tenggat mendatang.</p>
            @endforelse
        </div>
    @endif
@endif
@if (in_array($role, ['hr_admin', 'executive']))
    <div class="card mt-3"><h3>Kuota vs Terisi</h3>
        <x-datatable id="dashboard-quotas" :columns="[['title' => 'Bidang'], ['title' => 'Terisi'], ['title' => 'Kuota'], ['title' => 'Pemakaian']]" mode="client">
            <tbody>
            @foreach ($fields as $field)
                @php $capacity = max(1, $field['quota']); @endphp
                <tr>
                    <td>{{ $field['name'] }}</td>
                    <td>{{ $field['filled'] }}</td>
                    <td>{{ $field['quota'] }}</td>
                    <td>
                        <div class="progress" role="progressbar" aria-label="Kuota {{ $field['name'] }}" aria-valuenow="{{ $field['filled'] }}" aria-valuemin="0" aria-valuemax="{{ $field['quota'] }}"><div class="progress-bar bg-success" style="width:{{ min(100, $field['filled'] / $capacity * 100) }}%"></div></div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </x-datatable>
    </div>
@endif
@endsection
