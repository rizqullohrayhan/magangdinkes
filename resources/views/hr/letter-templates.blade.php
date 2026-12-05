@extends('layouts.app')
@section('title', 'Template Surat')
@section('content')
<x-page-title title="Template Surat" />
<div class="card p-3 mb-3">
    <p>Versi aktif: {{ $activePath === '' ? 'Bawaan' : 'Unggahan SDMK' }}</p>
    <form method="POST" action="{{ route('hr.letter-templates.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="form-label" for="template">Unggah template Word (.docx, maksimal 5 MB)</label>
        <input id="template" class="form-control" type="file" name="template" accept=".docx" required>
        @error('template')<p class="text-danger">{{ $message }}</p>@enderror
        <button class="btn btn-primary mt-3">Unggah dan aktifkan</button>
    </form>
    @if ($activePath !== '')
        <form class="mt-2" method="POST" action="{{ route('hr.letter-templates.restore') }}">
            @csrf @method('DELETE')
            <button class="btn btn-outline-secondary">Kembali ke bawaan</button>
        </form>
    @endif
    @if (session('unknown_placeholders'))
        <div class="alert alert-warning mt-3">Placeholder tidak dikenal: {{ implode(', ', session('unknown_placeholders')) }}. Teks tersebut akan tetap terlihat di draft.</div>
    @endif
</div>
<div class="card p-3 mb-3">
    <h2 class="h5">Riwayat unggahan</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Versi</th><th>Berkas</th><th>Diunggah</th><th>Placeholder tidak dikenal</th></tr></thead>
            <tbody>
                @forelse ($versions as $version)
                    <tr>
                        <td>{{ $version->id }} @if ($activePath === $version->path)<x-badge label="Aktif" color="success" />@endif</td>
                        <td>{{ $version->original_name }}</td>
                        <td>{{ $version->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ implode(', ', $version->unknown_placeholders) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada unggahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $versions->links() }}
</div>
<div class="card p-3">
    <h2 class="h5">Placeholder yang tersedia</h2>
    <p>Letakkan <code>${no}</code>, <code>${nama}</code>, dan <code>${penempatan}</code> dalam satu baris tabel.</p>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Placeholder</th><th>Sumber data</th></tr></thead>
            <tbody>
                @foreach ($placeholders as $placeholder => $description)
                    <tr><td><code>{{ '${'.$placeholder.'}' }}</code></td><td>{{ $description }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
