@extends('layouts.app')
@section('title', 'Penempatan Aktif')
@section('content')
<x-page-title title="Belum Ada Penempatan Aktif" />
<div class="alert alert-info">Akun Anda belum memiliki penempatan magang yang aktif. Menu peserta akan tersedia setelah SDMK menetapkan penempatan.</div>
<a class="btn btn-outline-primary" href="{{ route('in.placements.history') }}">Riwayat penempatan</a>
<a class="btn btn-primary" href="{{ route('apply') }}">Ajukan magang lagi</a>
@endsection
