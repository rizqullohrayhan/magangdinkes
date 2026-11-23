@extends('layouts.app')
@section('title', 'Papan Tugas')
@section('content')
<x-page-title title="Papan Tugas" />
@include('partials.board')
<div class="card mt-3"><h3>Komentar</h3><form method="POST" action="{{ route('demo.save') }}">@csrf<textarea class="form-control" name="comment" rows="2"></textarea><div class="mt-3"><button class="btn btn-outline-secondary">Kirim Komentar</button></div></form></div>
@endsection
