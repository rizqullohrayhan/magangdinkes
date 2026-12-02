@extends('layouts.app')
@section('title','Tinjau Laporan Akhir')
@section('content')
<x-page-title title="Laporan Akhir Peserta" />
<div class="card"><x-datatable id="supervisor-final-reports-table" :columns="[['title' => 'Peserta'], ['title' => 'Versi'], ['title' => 'Dikirim'], ['title' => 'Berkas'], ['title' => 'Tinjauan']]" mode="client"><tbody>
@forelse($reports as $report)<tr><td>{{ $report->placement->intern->user->name }}</td><td>v{{ $report->version }} · <x-badge :label="$report->status->label()" :color="$report->status->color()" /></td><td>{{ $report->submitted_at?->translatedFormat('j M Y H:i') }}</td><td><a href="{{ route('sv.final-reports.file',$report) }}">Unduh PDF</a></td><td>@if($report->status===\App\Enums\FinalReportStatus::SUBMITTED)<form method="POST" action="{{ route('sv.final-reports.decision',$report) }}" class="d-flex gap-2">@csrf<select class="form-select form-select-sm" name="decision"><option value="approve">Setujui</option><option value="revision">Minta revisi</option></select><input class="form-control form-control-sm" name="revision_note" placeholder="Catatan revisi wajib jika diminta"><button class="btn btn-primary btn-sm">Simpan</button></form>@else{{ $report->revision_note ?? 'Sudah ditinjau' }}@endif</td></tr>@empty<tr><td colspan="5">Tidak ada laporan untuk placement aktif.</td></tr>@endforelse
</tbody></x-datatable></div>
@endsection
