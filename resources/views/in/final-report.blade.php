@extends('layouts.app')
@section('title','Laporan Akhir')
@section('content')
<x-page-title title="Laporan Akhir" sub="Setiap revisi membentuk versi baru." />
@if($canUpload)<div class="card mb-3"><h3>Unggah Laporan PDF</h3><form method="POST" action="{{ route('in.final-report.store') }}" enctype="multipart/form-data">@csrf<label class="form-label">Berkas PDF (maks. 10 MB)</label><input class="form-control" type="file" name="file" accept="application/pdf,.pdf" required><button class="btn btn-primary mt-3">Unggah versi berikutnya</button>@error('file')<div class="text-danger">{{ $message }}</div>@enderror</form></div>@else<div class="alert alert-info">Unggahan berikutnya tersedia setelah {{ __('terms.supervisor_lower') }} meminta revisi.</div>@endif
<div class="card"><h3>Riwayat Versi</h3><div class="table-responsive"><table class="table"><thead><tr><th>Versi</th><th>Dikirim</th><th>Status</th><th>Catatan revisi</th><th>Berkas</th></tr></thead><tbody>
@forelse($reports as $report)<tr><td>v{{ $report->version }}</td><td>{{ $report->submitted_at?->translatedFormat('j M Y H:i') ?? '—' }}</td><td><x-badge :label="$report->status->label()" :color="$report->status->color()" /></td><td>{{ $report->revision_note ?? '—' }}</td><td><a href="{{ route('in.final-report.download',$report) }}" target="_blank" rel="noopener">Lihat PDF</a></td></tr>@empty<tr><td colspan="5">Belum ada laporan akhir.</td></tr>@endforelse</tbody></table></div>{{ $reports->links() }}</div>
@include('in.partials.final-report-products')
@endsection
@push('scripts')
    @if ($canEditProducts)<script src="{{ asset('js/final-report-products.js') }}" defer></script>@endif
@endpush
