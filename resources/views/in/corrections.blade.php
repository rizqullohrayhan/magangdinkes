@extends('layouts.app')
@section('title', 'Koreksi Presensi')
@section('content')
<x-page-title title="Koreksi Presensi" sub="Pilih presensi Anda dan masukkan waktu yang benar." />
@error('attendance_id')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror
@php($columns = [['data' => 'date', 'name' => 'date', 'title' => 'Tanggal'], ['data' => 'times', 'name' => 'check_in_at', 'title' => 'Waktu saat ini'], ['data' => 'status_badge', 'name' => 'status', 'title' => 'Status presensi'], ['data' => 'correction_form', 'name' => 'correction_form', 'title' => 'Koreksi']])
    <div class="card p-3">
        <x-datatable id="intern-corrections-table" :columns="$columns" :ajax="route('in.corrections.data')" mode="server" />
    </div>
@endsection