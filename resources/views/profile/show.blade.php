@extends('layouts.app')

@section('title', __('profile.title'))

@section('content')
@include('profile.email', ['account'=>null, 'pending'=>$pendingEmail])
@if($user->role === \App\Enums\UserRole::HR_ADMIN)
    <a class="btn btn-outline-primary mb-3" href="{{ route('hr.email.history') }}">Riwayat perubahan email</a>
@endif
<div class="row g-3">
    <div class="col-lg-6">
        <section class="card card-body h-100">
            <h2 class="h5">{{ __('profile.identity') }}</h2>
            <p class="text-muted">{{ __('profile.identity_help') }}</p>
            <dl class="mb-0">
                <dt>Nama lengkap</dt><dd>{{ $user->name }}</dd>
                <dt>Email login</dt><dd>{{ $user->email }}</dd>
                <dt>{{ __('profile.division_subdivision') }}</dt>
                <dd>{{ $subdivision?->division?->name ?? '—' }} / {{ $subdivision?->name ?? '—' }}</dd>
                <dt>Peran</dt>
                <dd>{{ $user->role === \App\Enums\UserRole::SUPERVISOR ? __('terms.supervisor') : $user->role->label() }}</dd>
                @if ($user->role === \App\Enums\UserRole::INTERN)
                    <dt>NIM/NIS</dt><dd>{{ $contact?->student_number ?? '—' }}</dd>
                    <dt>Kampus/sekolah</dt><dd>{{ $contact?->institution_name ?? $contact?->institution?->name ?? '—' }}</dd>
                    <dt>Jurusan</dt><dd>{{ $contact?->major ?? '—' }}</dd>
                    <dt>Jenjang</dt><dd>{{ $contact?->education_level?->label() ?? '—' }}</dd>
                @endif
            </dl>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card card-body h-100">
            <h2 class="h5">{{ __('profile.contact') }}</h2>
            @if ($contact === null)
                <p class="mb-0">{{ __('profile.contact_unavailable') }}</p>
            @else
                <form method="POST" action="{{ route($profileRoute.'.contact') }}">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="phone">Nomor HP</label>
                    <input class="form-control mb-3" id="phone" name="phone" type="tel" maxlength="20" value="{{ old('phone', $contact->phone) }}">
                    @if ($user->role === \App\Enums\UserRole::INTERN)
                        <label class="form-label" for="address">Alamat</label>
                        <textarea class="form-control mb-3" id="address" name="address" maxlength="2000">{{ old('address', $contact->address) }}</textarea>
                        <fieldset>
                            <legend class="h6">Kontak darurat</legend>
                            <label class="form-label" for="emergency_contact_name">Nama</label>
                            <input class="form-control mb-3" id="emergency_contact_name" name="emergency_contact_name" maxlength="100" value="{{ old('emergency_contact_name', $contact->emergency_contact_name) }}">
                            <label class="form-label" for="emergency_contact_relationship">Hubungan</label>
                            <input class="form-control mb-3" id="emergency_contact_relationship" name="emergency_contact_relationship" maxlength="100" value="{{ old('emergency_contact_relationship', $contact->emergency_contact_relationship) }}">
                            <label class="form-label" for="emergency_contact_phone">Nomor HP kontak darurat</label>
                            <input class="form-control mb-3" id="emergency_contact_phone" name="emergency_contact_phone" type="tel" maxlength="20" value="{{ old('emergency_contact_phone', $contact->emergency_contact_phone) }}">
                        </fieldset>
                    @endif
                    <button class="btn btn-primary" type="submit">Simpan kontak</button>
                </form>
            @endif
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card card-body h-100">
            <h2 class="h5">{{ __('profile.photo') }}</h2>
            <form method="POST" enctype="multipart/form-data" action="{{ route($profileRoute.'.photo.upload') }}">
                @csrf
                <label class="form-label" for="photo">Pilih foto (JPEG, PNG, WebP, maksimal 2 MB dan 2048 × 2048 piksel)</label>
                <input class="form-control mb-3" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required>
                <button class="btn btn-primary" type="submit">{{ $user->profile_photo_path ? 'Ganti foto' : 'Unggah foto' }}</button>
            </form>
            @if ($user->profile_photo_path)
                <div class="d-flex gap-2 mt-3">
                    <a href="{{ route($profileRoute.'.photo.download') }}" class="btn btn-outline-secondary">Unduh foto</a>
                    <form method="POST" action="{{ route($profileRoute.'.photo.delete') }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger" type="submit">Hapus foto</button>
                    </form>
                </div>
            @endif
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card card-body h-100">
            <h2 class="h5">Ganti kata sandi</h2>
            <form method="POST" action="{{ route($profileRoute.'.password') }}">
                @csrf
                @method('PUT')
                <label class="form-label" for="current_password">Kata sandi saat ini</label>
                <input class="form-control mb-3" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <label class="form-label" for="password">Kata sandi baru (minimal 8 karakter)</label>
                <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                <label class="form-label" for="password_confirmation">Konfirmasi kata sandi baru</label>
                <input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                <button class="btn btn-primary" type="submit">Ganti kata sandi</button>
            </form>
        </section>
    </div>
</div>
@endsection
