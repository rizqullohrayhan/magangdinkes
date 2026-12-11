@extends('layouts.app')
@section('title','Tinjau Laporan Akhir')
@section('content')
<x-page-title title="Laporan Akhir Peserta" />
<div class="card"><x-datatable id="supervisor-final-reports-table" :columns="[['title' => 'Peserta'], ['title' => 'Versi'], ['title' => 'Dikirim'], ['title' => 'Berkas'], ['title' => 'Hasil Produk'], ['title' => 'Tinjauan']]" mode="client"><tbody>
@forelse($reports as $report)<tr><td>{{ $report->placement->intern->user->name }}</td><td>v{{ $report->version }} · <x-badge :label="$report->status->label()" :color="$report->status->color()" /></td><td>{{ $report->submitted_at?->translatedFormat('j M Y H:i') }}</td><td><a href="{{ route('sv.final-reports.file',$report) }}" target="_blank" rel="noopener">Lihat PDF</a></td>
<td>
    <details>
        <summary>{{ $report->placement->finalReportProducts->count() }} hasil produk</summary>
        @foreach ($report->placement->finalReportProducts as $product)
            @include('partials.final-report-product', ['product' => $product, 'downloadRoute' => 'sv.final-report-products.download'])
        @endforeach
    </details>
</td><td>@if($report->placement->status === \App\Enums\PlacementStatus::ACTIVE && $report->status===\App\Enums\FinalReportStatus::SUBMITTED)<form method="POST" action="{{ route('sv.final-reports.decision',$report) }}" class="d-flex gap-2">@csrf<select data-select2 class="form-select form-select-sm" name="decision" aria-label="Keputusan laporan akhir"><option value="approve">Setujui</option><option value="revision">Minta revisi</option></select><input class="form-control form-control-sm" name="revision_note" placeholder="Catatan revisi wajib jika diminta"><button class="btn btn-primary btn-sm">Simpan</button></form>@else{{ $report->revision_note ?? 'Sudah ditinjau' }}@endif</td></tr>@empty<tr><td colspan="6">Belum ada laporan untuk penempatan Anda.</td></tr>@endforelse
</tbody></x-datatable></div>
@endsection
