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
@if (in_array($role, ['hr_admin', 'executive']))
    <div class="card mt-3"><h3>Kuota vs Terisi</h3>
        @foreach ($fields as $field)
            @php $capacity = max(1, $field['quota']); @endphp
            <div style="margin:10px 0"><div style="display:flex;justify-content:space-between"><span>{{ $field['name'] }}</span><b>{{ $field['filled'] }}/{{ $field['quota'] }}</b></div>
            <div class="progress" role="progressbar" aria-label="Kuota {{ $field['name'] }}" aria-valuenow="{{ $field['filled'] }}" aria-valuemin="0" aria-valuemax="{{ $field['quota'] }}">
                <div class="progress-bar bg-success" style="width:{{ min(100, $field['filled'] / $capacity * 100) }}%"></div>
            </div></div>
        @endforeach
    </div>
@endif
@endsection
