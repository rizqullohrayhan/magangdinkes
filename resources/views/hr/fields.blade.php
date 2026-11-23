@extends('layouts.app')
@section('title', 'Bidang & Kuota')
@section('content')
<x-page-title title="Master Bidang & Kuota" />
@php $headers = ['Bidang', 'Kuota', 'Terisi', 'Sisa']; $rows = collect(config('demo.fields'))->map(fn ($f) => [$f[0], ['input' => $f[1]], $f[2], ['badge' => $f[1] - $f[2] > 0 ? ($f[1] - $f[2]) . ' tersedia' : 'Penuh']])->all(); @endphp
<div class="card"><form method="POST" action="{{ route('demo.save') }}">@csrf<x-data-table :headers="$headers" :rows="$rows" /><div class="mt-3"><button class="btn btn-primary">Simpan</button></div></form></div>
@endsection
