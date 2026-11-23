@extends('layouts.app')
@section('title', 'Form Penilaian')
@section('content')
<x-page-title title="Form Penilaian" />
@php $weights = [['Disiplin & kehadiran', 20, 85], ['Kualitas pekerjaan', 30, 88], ['Inisiatif', 15, 80], ['Komunikasi & kerja sama', 15, 85], ['Laporan akhir', 20, 82]]; @endphp
<div class="card"><form method="POST" action="{{ route('demo.save') }}">@csrf
    <label class="form-label" for="intern">Peserta</label><select class="form-select" id="intern" name="intern" style="max-width:320px"><option>Rayhan Pratama</option><option>Dewi Anggraini</option></select>
    <div class="mt-3 table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Komponen</th><th>Bobot</th><th>Nilai (0-100)</th></tr></thead><tbody>
    @foreach ($weights as $w)<tr><td>{{ $w[0] }}</td><td>{{ $w[1] }}%</td><td><input class="form-control sc" type="number" min="0" max="100" value="{{ $w[2] }}" data-w="{{ $w[1] }}" aria-label="Nilai {{ $w[0] }}"></td></tr>@endforeach
    </tbody></table></div>
    <p class="mt-3" style="font-size:18px">Nilai akhir: <b id="tot">0</b> <span id="lst"><x-badge label="Draft" /></span></p>
    <small style="color:var(--muted)">Komponen dan bobot diatur oleh SDMK (tabel grading_components).</small>
    <div class="mt-3"><button class="btn btn-outline-secondary">Simpan Draft</button> <button type="button" class="btn btn-primary" id="lk">Kunci Penilaian</button></div>
</form></div>
@endsection
