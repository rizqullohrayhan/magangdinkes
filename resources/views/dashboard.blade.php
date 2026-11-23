@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
@php $h = config('demo.hero.' . $role); $fields = config('demo.fields'); @endphp
<section class="hero">
    <div class="eyebrow">{{ $h[0] }}</div>
    <h2>{{ $h[1] }}<em>{{ $h[2] }}</em></h2>
    <p>{{ $h[3] }}</p>
</section>
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
    @foreach (config('demo.stats.' . $role) as $s)
        <x-stat-card :icon="$s[0]" :label="$s[1]" :value="$s[2]" :sub="$s[3]" :tone="$s[4]" />
    @endforeach
</div>
@if (in_array($role, ['hr_admin', 'executive']))
    <div class="card mt-3"><h3>Kuota vs Terisi</h3>
        @foreach ($fields as $f)
            <div style="margin:10px 0"><div style="display:flex;justify-content:space-between"><span>{{ $f[0] }}</span><b>{{ $f[2] }}/{{ $f[1] }}</b></div>
            <div class="progress" role="progressbar" aria-label="Kuota {{ $f[0] }}" aria-valuenow="{{ $f[2] }}" aria-valuemin="0" aria-valuemax="{{ $f[1] }}">
                <div class="progress-bar bg-success" style="width:{{ $f[2] / $f[1] * 100 }}%"></div>
            </div></div>
        @endforeach
    </div>
@endif
@endsection
