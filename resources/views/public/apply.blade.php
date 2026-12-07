@extends('layouts.public')
@section('title', 'Ajukan Magang')
@section('content')
<div class="auth d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="card">
        <div class="eyebrow">Pengajuan</div>
        <h2 style="margin:4px 0 0">Form Pengajuan Magang</h2>
        <p>Lengkapi data diri dan periode magang yang diminta.</p>
        <form method="POST" action="{{ route('apply.submit') }}" enctype="multipart/form-data" data-quota-options="{{ route('public.quota-options') }}">
            @csrf
            <fieldset class="mb-3" data-application-members data-max="{{ $maxMembers }}">
                <legend class="h5">Anggota</legend>
                <p class="small">Anggota pertama adalah ketua dan penanggung jawab. Maksimal {{ $maxMembers }} anggota.</p>
                @error('members') <p class="text-danger">{{ $message }}</p> @enderror
                <div data-member-list>
                    @foreach ((array) old('members', [[]]) ?: [[]] as $index => $member)
                        @include('public.partials.application-member', ['index' => $index, 'member' => (array) $member])
                    @endforeach
                </div>
                <template data-member-template>
                    @include('public.partials.application-member', ['index' => '__INDEX__', 'member' => []])
                </template>
                <button type="button" class="btn btn-outline-primary mt-2" data-add-member>Tambah anggota</button>
            </fieldset>
            {{-- <label class="form-label required" for="address">Alamat domisili ketua</label>
            <textarea class="form-control" id="address" name="address" rows="3" required>{{ old('address') }}</textarea> --}}
            <x-select name="institution_id" id="institution_id" label="Institusi"
                :options="$institutions->pluck('name', 'id')" placeholder="Institusi lain"
                :ajax="route('public.lookups.institutions')" />
            <label class="form-label" for="institution_name">Nama institusi jika belum terdaftar</label>
            <input class="form-control" id="institution_name" name="institution_name" value="{{ old('institution_name') }}">
            <div class="row g-3 mt-1">
                <div class="col-12 col-md-6">
                    <label class="form-label required" for="requested_start_date">Tanggal mulai</label>
                    <input class="form-control" id="requested_start_date" type="date" name="requested_start_date" value="{{ old('requested_start_date', $startDate) }}" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label required" for="requested_end_date">Tanggal selesai</label>
                    <input class="form-control" id="requested_end_date" type="date" name="requested_end_date" value="{{ old('requested_end_date', $endDate) }}" required>
                </div>
            </div>
            <label class="form-label required" for="preferred_subdivision_id">Sub-bidang pilihan</label>
            <select data-select2 data-always-search id="preferred_subdivision_id" name="preferred_subdivision_id" required
                @class(['form-select', 'is-invalid' => $errors->has('preferred_subdivision_id')])
                @error('preferred_subdivision_id') aria-describedby="preferred-subdivision-error" @enderror>
                <option value="">Pilih sub-bidang</option>
                @foreach ($subdivisions as $division => $options)
                    <optgroup label="{{ $division }}">
                        @foreach ($options as $option)
                            <option value="{{ $option['id'] }}" data-option-label="{{ $option['name'] }}"
                                data-quota="{{ !$option['has_quota'] ? 'kuota belum tersedia' : ($option['remaining'] > 0 ? 'sisa '.$option['remaining'] : 'kuota penuh') }}" @selected((string) old('preferred_subdivision_id') === (string) $option['id'])>
                                {{ $option['name'] }} — 
                                {{ $option['has_quota'] ? ($option['remaining'] > 0 ? 'sisa '.$option['remaining'] : 'kuota penuh') : 'kuota belum tersedia' }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('preferred_subdivision_id') <div class="invalid-feedback" id="preferred-subdivision-error">{{ $message }}</div> @enderror
            <small class="text-secondary">Sub-bidang penuh tetap dapat dipilih. SDMK dapat menawarkan penempatan pada sub-bidang lain.</small>
            <fieldset class="mt-3">
                <legend class="h5">Data Surat Pengantar</legend>
                @foreach ([
                    'cover_letter_number' => 'Nomor surat',
                    'cover_letter_date' => 'Tanggal surat',
                    'cover_letter_signer_position' => 'Jabatan penanda tangan',
                    'cover_letter_place' => 'Lokasi surat',
                ] as $field => $label)
                    <label class="form-label required" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}"
                        type="{{ $field === 'cover_letter_date' ? 'date' : 'text' }}"
                        @if ($field === 'cover_letter_date') max="{{ now()->toDateString() }}" @else maxlength="255" @endif
                        value="{{ old($field) }}" required>
                    @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                @endforeach
            </fieldset>
            <label class="form-label required mt-3" for="cover_letter">Surat pengantar (PDF, maksimal 2 MB)</label>
            <input class="form-control" id="cover_letter" type="file" name="cover_letter" accept="application/pdf,.pdf" required>
            <label class="form-check mt-3">
                <input class="form-check-input" type="checkbox" name="data_consent" value="1" @checked(old('data_consent')) required>
                <span class="form-check-label">Saya menyetujui pemrosesan data pribadi seluruh anggota untuk keperluan pengelolaan program magang.</span>
            </label>
            <x-captcha />
            <button class="btn btn-primary w-100 d-inline-flex justify-content-center mt-3">Kirim pengajuan</button>
        </form>
    </div>
</div>
@endsection
