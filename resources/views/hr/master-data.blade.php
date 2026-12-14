@extends('layouts.app')
@section('title', $title)
@section('content')
    <x-page-title :title="$title" />
    @php
        $columns = $resource === 'renstra'
            ? [
                ['title' => 'Kode program/kegiatan/subkegiatan'],
                ['title' => 'Program/kegiatan/subkegiatan'],
                ['title' => 'Indikator program/kegiatan/subkegiatan'],
                ['title' => 'Status'],
                ['title' => 'Aksi'],
            ]
            : [
                ['title' => 'Data'],
                ['title' => 'Informasi'],
                ['title' => 'Status'],
                // Subdivision edit forms repeat every division name in their dropdown.
                ['title' => 'Aksi', 'searchable' => $resource !== 'subdivisions'],
            ];
    @endphp
    @if($resource === 'grade-components')
        <div class="alert {{ abs($activeWeightTotal - 100) < 0.01 ? 'alert-success' : 'alert-warning' }}">
            Total bobot komponen aktif: <strong>{{ number_format($activeWeightTotal, 2) }}%</strong>. 
            Penilaian hanya dapat dibuat jika totalnya 100%.
        </div>
    @endif
    @if(in_array($resource, ['renstra', 'supervisors'], true))
        @if($resource === 'supervisors')
            @can('restore', \App\Models\User::class)
                <a class="btn btn-outline-secondary mb-3" href="{{ route('hr.accounts.archived') }}">Akun diarsipkan</a>
            @endcan
        @endif
        @php($uploadField = $resource === 'supervisors' ? 'supervisor_file' : 'renstra_file')
        @if(session($resource . '_import_status'))
            <div class="alert alert-success" role="status">{{ session($resource . '_import_status') }}</div>
        @endif
        <div class="card mb-3">
            <h2 class="h5">Impor data {{ $title }}</h2>
            <p class="small text-muted">Gunakan Excel (.xlsx) atau CSV UTF-8, maksimal 2 MB dan 1.000 baris data. Untuk Excel, gunakan lembar pertama dengan judul kolom sesuai template.</p>
            @if($resource === 'supervisors')
                <p class="small text-muted">Nama dan email wajib diisi. Kode sub-bidang dapat dilihat di Master Data Sub-bidang. Simpan NIP, nomor HP, dan kode sub-bidang sebagai teks di Excel agar nol di depan tetap terbaca. Akun baru akan menerima email untuk mengatur kata sandi.</p>
            @else
                <p class="small text-muted">Kode boleh kosong. Isi status dengan 1 untuk aktif atau 0 untuk nonaktif. Status kosong dianggap aktif.</p>
            @endif
            <form method="POST" action="{{ route('hr.master.' . $resource . '.import') }}" enctype="multipart/form-data">
                @csrf
                <label class="form-label" for="{{ $uploadField }}">Berkas Excel atau CSV</label>
                <input class="form-control @error($uploadField) is-invalid @enderror" type="file"
                    id="{{ $uploadField }}" name="{{ $uploadField }}" accept=".xlsx,.csv" required>
                @error($uploadField)
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary">Impor data</button>
                    <a class="btn btn-outline-secondary" href="{{ route('hr.master.' . $resource . '.template') }}">Unduh template CSV</a>
                </div>
            </form>
        </div>
    @endif
    <div class="card mb-3">
        <h2 class="h5">Tambah {{ strtolower($title) }}</h2>
        <form method="POST" action="{{ route('hr.master.' . $resource . '.store') }}">
            @csrf
            @include('hr.partials.master-fields', ['record' => null])
            <button class="btn btn-primary mt-3">Simpan</button>
        </form>
    </div>
    @if(session('master_restore_link'))
        <a class="btn btn-outline-primary mb-3" href="{{ session('master_restore_link') }}">Pulihkan data arsip itu</a>
    @endif
    <div class="card">
        @if($canShowArchive)
            <form method="GET" class="mb-3">
                <label><input type="checkbox" name="archive" value="1" @checked($showArchived)> Tampilkan arsip</label>
                <button class="btn btn-outline-secondary btn-sm">Terapkan</button>
            </form>
        @endif
        <x-datatable id="master-data-{{ $resource }}" :columns="$columns" mode="client">
            <tbody>
                @foreach($records as $record)
                            @php($archived = $canShowArchive && $record->trashed())
                            <tr @if($archived) id="archive-{{ $record->id }}" @endif>
                                @if($resource === 'renstra')
                                    <td>{{ $record->code }}</td>
                                    <td>{{ $record->program_name }}</td>
                                    <td>{{ $record->indicator }}</td>
                                @else
                                    <td><strong>{{ match ($resource) {
                            'divisions', 'subdivisions', 'institutions', 'locations', 'grade-components' => $record->name,
                            'quotas' => $record->subdivision->division->name . ' · ' . $record->subdivision->name,
                            'supervisors' => $record->user->name,
                        } }}</strong>
                                        @if($resource === 'divisions')<br><small>{{ $record->code }}</small>@endif
                                        @if($resource === 'subdivisions')<br><small>{{ $record->division->name }} ·
                                        {{ $record->code }}</small>@endif
                                        @if($resource === 'supervisors')<br><small>{{ $record->user->email }}</small>@endif
                                    </td>
                                    <td>{{ match ($resource) {
                            'divisions' => $record->subdivisions_count . ' sub-bidang',
                            'subdivisions' => $record->quotas_count . ' kuota · ' . $record->placements_count . ' penempatan',
                            'quotas' => $record->quota . ' kuota',
                            'institutions' => $record->type->label(),
                            'supervisors' => ($record->subdivision?->name ?? 'Belum ditetapkan') . ' · ' . ($record->position ?? '—'),
                            'locations' => ($record->subdivision?->name ?? 'Berlaku umum') . ' · ' . $record->latitude . ', ' . $record->longitude . ' · ' . $record->radius_m . ' m',
                            'grade-components' => number_format((float) $record->weight, 2) . '%' . ' | Kurang: ' . ($record->desc_kurang ?? '-') . ' | Cukup: ' . ($record->desc_cukup ?? '-') . ' | Baik: ' . ($record->desc_baik ?? '-'),
                        } }}
                                        @if($resource === 'locations')
                                            <br><a href="https://www.openstreetmap.org/?mlat={{ $record->latitude }}&amp;mlon={{ $record->longitude }}#map=18/{{ $record->latitude }}/{{ $record->longitude }}" target="_blank" rel="noopener noreferrer">Lihat di peta</a>
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    @if($archived)
                                        <x-badge label="Diarsipkan" type="secondary" />
                                    @elseif(in_array($resource, ['divisions', 'subdivisions', 'locations', 'grade-components', 'renstra'], true))
                                        <x-badge :label="$record->is_active ? 'Aktif' : 'Nonaktif'" :type="$record->is_active ? 'success' : 'secondary'" />
                                    @else
                                        <x-badge label="Tersedia" type="success" />
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if($archived)
                                        @can('restore', \App\Services\MasterDataService::class)
                                            <form method="POST" action="{{ route('hr.master.' . $resource . '.restore', ['record' => $record->id]) }}"
                                                onsubmit="return confirm('Pulihkan data arsip ini?')">
                                                @csrf
                                                <button class="btn btn-outline-primary btn-sm">Pulihkan</button>
                                            </form>
                                        @endcan
                                    @else
                                    @if($record->archived_master_children_count && $record->is_active)
                                        @can('restore', \App\Services\MasterDataService::class)
                                            <form class="mb-2" method="POST" action="{{ route('hr.master.' . $resource . '.restore-children', $record->id) }}"
                                                onsubmit="return confirm('Pulihkan data master turunan yang diarsipkan?')">
                                                @csrf
                                                <button class="btn btn-outline-primary btn-sm">Pulihkan data turunan ({{ $record->archived_master_children_count }})</button>
                                            </form>
                                        @endcan
                                    @endif
                                    <details>
                                        <summary class="btn btn-outline-primary btn-sm">Ubah</summary>
                                        <form class="card mt-2" method="POST"
                                            action="{{ route('hr.master.' . $resource . '.update', ['record' => $record->id]) }}">
                                            @csrf @method('PUT')
                                            @include('hr.partials.master-fields', ['record' => $record])
                                            <button class="btn btn-primary btn-sm mt-2">Simpan perubahan</button>
                                        </form>
                                    </details>
                                    <form class="mt-2" method="POST"
                                        action="{{ route('hr.master.' . $resource . '.destroy', ['record' => $record->id]) }}"
                                        onsubmit="return confirm('Nonaktifkan atau hapus data ini?')">
                                        @csrf @method('DELETE')
                                        <button
                                            class="btn btn-outline-danger btn-sm">{{ in_array($resource, ['grade-components', 'renstra'], true) ? 'Nonaktifkan' : 'Hapus' }}</button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                @endforeach
            </tbody>
        </x-datatable>
    </div>
@endsection
