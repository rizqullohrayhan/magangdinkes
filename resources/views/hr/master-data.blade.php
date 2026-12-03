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
            : [['title' => 'Data'], ['title' => 'Informasi'], ['title' => 'Status'], ['title' => 'Aksi']];
    @endphp
    @if($resource === 'grade-components')
        <div class="alert {{ abs($activeWeightTotal - 100) < 0.01 ? 'alert-success' : 'alert-warning' }}">
            Total bobot komponen aktif: <strong>{{ number_format($activeWeightTotal, 2) }}%</strong>. 
            Penilaian hanya dapat dibuat jika totalnya 100%.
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
    <div class="card">
        <x-datatable id="master-data-{{ $resource }}" :columns="$columns" mode="client">
            <tbody>
                @foreach($records as $record)
                            <tr>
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
                            'subdivisions' => $record->quotas_count . ' periode kuota · ' . $record->placements_count . ' penempatan',
                            'quotas' => $record->period_start->format('d/m/Y') . ' – ' . $record->period_end->format('d/m/Y') . ' · ' . $record->quota . ' kuota',
                            'institutions' => $record->type->label(),
                            'supervisors' => ($record->subdivision?->name ?? 'Belum ditetapkan') . ' · ' . ($record->position ?? '—'),
                            'locations' => ($record->subdivision?->name ?? 'Berlaku umum') . ' · ' . $record->latitude . ', ' . $record->longitude . ' · ' . $record->radius_m . ' m',
                            'grade-components' => number_format((float) $record->weight, 2) . '%',
                        } }}
                                        @if($resource === 'locations')
                                            <br><a href="https://www.openstreetmap.org/?mlat={{ $record->latitude }}&amp;mlon={{ $record->longitude }}#map=18/{{ $record->latitude }}/{{ $record->longitude }}" target="_blank" rel="noopener noreferrer">Lihat di peta</a>
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    @if(in_array($resource, ['divisions', 'subdivisions', 'locations', 'grade-components', 'renstra'], true))
                                        <x-badge :label="$record->is_active ? 'Aktif' : 'Nonaktif'" :type="$record->is_active ? 'success' : 'secondary'" />
                                    @else
                                        <x-badge label="Tersedia" type="success" />
                                    @endif
                                </td>
                                <td class="text-nowrap">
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
                                </td>
                            </tr>
                @endforeach
            </tbody>
        </x-datatable>
    </div>
@endsection
