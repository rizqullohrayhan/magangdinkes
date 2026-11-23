@extends('layouts.app')
@section('title', 'Komponen Nilai')
@section('content')
<x-page-title title="Komponen Nilai" />
<div class="card"><form method="POST" action="{{ route('demo.save') }}">@csrf
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Komponen</th><th>Bobot (%)</th></tr></thead><tbody>
    @foreach ([['Disiplin & kehadiran', 20], ['Kualitas pekerjaan', 30], ['Inisiatif', 15], ['Komunikasi & kerja sama', 15], ['Laporan akhir', 20]] as $w)<tr><td>{{ $w[0] }}</td><td><input class="form-control sc wb" type="number" value="{{ $w[1] }}" aria-label="Bobot {{ $w[0] }}"></td></tr>@endforeach
    </tbody></table></div><p class="mt-3" id="wt"></p><button class="btn btn-primary">Simpan</button></form></div>
@endsection
