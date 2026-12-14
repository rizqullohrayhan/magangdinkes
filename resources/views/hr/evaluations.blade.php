@extends('layouts.app')
@section('title', 'Penilaian Terkunci')
@section('content')
    <x-page-title title="Penilaian Terkunci"
        sub="Pembukaan kunci hanya dilakukan SDMK dengan alasan yang dicatat pada audit log." />
    <div class="card"><x-datatable id="hr-evaluations-table" :columns="[['title' => 'Peserta'], ['title' => __('terms.supervisor')], ['title' => 'Nilai akhir'], ['title' => 'Dikunci'], ['title' => 'Buka kunci']]" mode="client">
            <tbody>
                @forelse($evaluations as $evaluation)
                    <tr>
                        <td>{{ $evaluation->placement->intern->user->name }}</td>
                        <td>{{ $evaluation->placement->supervisor->user->name }}</td>
                        <td>{{ number_format((float) $evaluation->final_score, 2) }}</td>
                        <td>{{ $evaluation->locked_at?->translatedFormat('j M Y H:i') }}<br>{{ $evaluation->locker?->name }}
                        </td>
                        <td>
                            <x-assessment-download prefix="hr" :evaluation="$evaluation" :placement="$evaluation->placement" />
        <form method="POST" action="{{ route('hr.evaluations.unlock', $evaluation) }}" class="d-flex gap-2">
                                @csrf<input class="form-control" name="reason" minlength="5" placeholder="Alasan membuka kunci"
                                    required><button class="btn btn-warning">Buka kunci</button></form>
                        </td>
                </tr>@empty<tr>
                    <td colspan="5">Tidak ada penilaian terkunci.</td>
                </tr>@endforelse
            </tbody>
        </x-datatable></div>
@endsection