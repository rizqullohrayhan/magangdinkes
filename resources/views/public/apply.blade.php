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
            <label class="form-label required" for="full_name">Nama lengkap</label>
            <input class="form-control" id="full_name" name="full_name" value="{{ old('full_name') }}" required>
            <label class="form-label required" for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required>
            <label class="form-label required" for="phone">Nomor telepon</label>
            <input class="form-control" id="phone" name="phone" type="tel" value="{{ old('phone') }}" required>
            <label class="form-label required" for="student_number">NIM/NIS</label>
            <input class="form-control" id="student_number" name="student_number" value="{{ old('student_number') }}" required>
            <label class="form-label required" for="major">Jurusan/Program studi</label>
            <input class="form-control" id="major" name="major" value="{{ old('major') }}" required>
            <label class="form-label required" for="education_level">Jenjang pendidikan</label>
            <select class="form-select" id="education_level" name="education_level" required>
                <option value="">Pilih jenjang</option>
                @foreach (\App\Enums\EducationLevel::cases() as $level)
                    <option value="{{ $level->value }}" @selected(old('education_level') === $level->value)>{{ $level->label() }}</option>
                @endforeach
            </select>
            <label class="form-label required" for="address">Alamat domisili</label>
            <textarea class="form-control" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
            <label class="form-label" for="institution_id">Institusi</label>
            <select class="form-select" id="institution_id" name="institution_id">
                <option value="">Institusi lain</option>
                @foreach ($institutions as $institution)
                    <option value="{{ $institution->id }}" @selected((string) old('institution_id') === (string) $institution->id)>
                        {{ $institution->name }}
                    </option>
                @endforeach
            </select>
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
            <select class="form-select" id="preferred_subdivision_id" name="preferred_subdivision_id" required>
                <option value="">Pilih sub-bidang</option>
                @foreach ($subdivisions as $division => $options)
                    <optgroup label="{{ $division }}">
                        @foreach ($options as $option)
                            <option value="{{ $option['id'] }}" @selected((string) old('preferred_subdivision_id') === (string) $option['id'])>
                                {{ $option['name'] }} — 
                                {{ $option['has_quota'] ? ($option['remaining'] > 0 ? 'sisa '.$option['remaining'] : 'kuota penuh') : 'kuota belum tersedia' }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <small class="text-secondary">Sub-bidang penuh tetap dapat dipilih. SDMK dapat menawarkan penempatan pada sub-bidang lain.</small>
            <label class="form-label required mt-3" for="cover_letter">Surat pengantar (PDF, maksimal 2 MB)</label>
            <input class="form-control" id="cover_letter" type="file" name="cover_letter" accept="application/pdf,.pdf" required>
            <label class="form-check mt-3">
                <input class="form-check-input" type="checkbox" name="data_consent" value="1" @checked(old('data_consent')) required>
                <span class="form-check-label">Saya menyetujui pemrosesan data pribadi untuk keperluan pengelolaan program magang.</span>
            </label>
            <x-captcha />
            <button class="btn btn-primary w-100 d-inline-flex justify-content-center mt-3">Kirim pengajuan</button>
        </form>
    </div>
</div>
@endsection
