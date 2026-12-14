@extends('layouts.app')
@section('title','Penilaian Peserta')
@section('content')
<x-page-title title="Penilaian {{ $placement->intern->user->name }}" sub="{{ $placement->subdivision->name }} · {{ $placement->start_date->format('d M Y') }}–{{ $placement->end_date->format('d M Y') }}" />
<x-assessment-download prefix="sv" :evaluation="$evaluation" :placement="$placement" />
        <div class="card mb-3"><h3>Laporan Akhir Terbaru</h3>@if($latestReport)<p>Versi {{ $latestReport->version }} · <x-badge :label="$latestReport->status->label()" :color="$latestReport->status->color()" /> @if($latestReport->revision_note)<br>Catatan: {{ $latestReport->revision_note }}@endif</p>@else<p>Belum ada laporan akhir.</p>@endif</div>
<div class="card"><h3>Komponen Penilaian</h3><p>Total bobot aktif: <b>{{ number_format((float)$components->sum('weight'),2) }}%</b></p>
@if(abs((float)$components->sum('weight')-100)>=0.01)<div class="alert alert-warning">Total bobot harus 100% sebelum penilaian dapat digunakan.</div>@endif
@if($evaluation?->locked_at)<div class="alert alert-success">Terkunci {{ $evaluation->locked_at->translatedFormat('j M Y H:i') }} · Nilai akhir {{ number_format((float)$evaluation->final_score,2) }}</div>@endif
<form method="POST" action="{{ route('sv.evaluations.update',$placement) }}">@csrf @method('PUT')<div class="table-responsive"><table class="table"><thead><tr><th>Komponen</th><th>Bobot saat ini</th><th>Nilai (0–100)</th><th>Bobot snapshot</th></tr></thead><tbody>
@foreach($components as $component)@php($detail=$evaluation?->details->firstWhere('grade_component_id',$component->id))<tr><td>{{ $component->name }}</td><td>{{ number_format((float)$component->weight,2) }}%</td><td><input class="form-control" type="number" name="scores[{{ $component->id }}]" min="0" max="100" step="0.01" value="{{ old('scores.'.$component->id,$detail?->score) }}" {{ $evaluation?->locked_at ? 'disabled' : '' }}></td><td>{{ $detail ? number_format((float)$detail->weight_snapshot,2).'%' : '—' }}</td></tr>@endforeach
</tbody></table></div>@if(!$evaluation?->locked_at)<button class="btn btn-outline-primary" {{ abs((float)$components->sum('weight')-100)>=0.01 ? 'disabled' : '' }}>Simpan Draf</button>@endif</form>
@if($evaluation)<p class="mt-3">Nilai akhir saat ini: <b>{{ $evaluation->final_score === null ? 'Belum lengkap' : number_format((float)$evaluation->final_score,2) }}</b></p>@endif
@php($allScoresPresent=$evaluation && $components->count()>0 && $evaluation->details->whereIn('grade_component_id',$components->modelKeys())->count()===$components->count())
@if(!$evaluation?->locked_at)<form method="POST" action="{{ route('sv.evaluations.lock',$placement) }}" class="mt-2">@csrf<button class="btn btn-primary" {{ !($allScoresPresent && $latestReport?->status===\App\Enums\FinalReportStatus::APPROVED && abs((float)$components->sum('weight')-100)<0.01) ? 'disabled' : '' }}>Kunci Penilaian</button></form>@endif
</div>
@endsection

