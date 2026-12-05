@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
    <x-page-title title="Pengaturan" />
    <div class="row row-cols-1 row-cols-md-2 g-3">
        <div class="card">
            <h3>Aturan Presensi dan Pengajuan</h3>
            <form method="POST" action="{{ route('hr.settings.update') }}">@csrf @method('PUT')
                <label class="form-label" for="min_attendance_percent">Ambang kehadiran minimal (%)</label>
                <input class="form-control" id="min_attendance_percent" type="number" name="min_attendance_percent" min="0" max="100" value="{{ old('min_attendance_percent', $minAttendancePercent) }}" required>
                <label class="form-label" for="check_in_time">Jam masuk</label><input class="form-control" id="check_in_time" type="time" name="check_in_time" value="{{ old('check_in_time', $checkInTime) }}" required>
                <label class="form-label" for="min_check_out_time">Jam pulang minimal (WIB)</label>
                <input class="form-control" id="min_check_out_time" type="time" name="min_check_out_time"
                    value="{{ old('min_check_out_time', $minCheckOutTime) }}" required>
                @error('min_check_out_time')<p class="text-danger">{{ $message }}</p>@enderror
                <label class="form-label" for="min_check_out_time_friday">Jam pulang minimal Jumat (WIB)</label>
                <input class="form-control" id="min_check_out_time_friday" type="time" name="min_check_out_time_friday"
                    value="{{ old('min_check_out_time_friday', $minCheckOutTimeFriday) }}">
                <small>Kosongkan untuk memakai jam pulang minimal biasa.</small>
                @error('min_check_out_time_friday')<p class="text-danger">{{ $message }}</p>@enderror
                <label class="form-label d-block mt-2" for="attendance_photo_mode">Mode foto presensi</label>
                <select class="form-select" id="attendance_photo_mode" name="attendance_photo_mode" required>
                    <option value="live_camera" @selected(old('attendance_photo_mode', $attendancePhotoMode) === 'live_camera')>Kamera langsung</option>
                    <option value="off" @selected(old('attendance_photo_mode', $attendancePhotoMode) === 'off')>Mode darurat tanpa foto</option>
                </select>
                @error('attendance_photo_mode')<p class="text-danger">{{ $message }}</p>@enderror
                <label class="form-label" for="late_tolerance_minutes">Toleransi terlambat (menit)</label>
                <input class="form-control" id="late_tolerance_minutes" type="number" name="late_tolerance_minutes" min="0" max="180" value="{{ old('late_tolerance_minutes', $lateToleranceMinutes) }}" required>
                <label class="form-label" for="photo_retention_days">Masa simpan foto presensi (hari)</label>
                <input class="form-control" id="photo_retention_days" type="number" name="photo_retention_days" min="30" max="3650" value="{{ old('photo_retention_days', $photoRetentionDays) }}" required>
                <label class="form-label" for="working_days">Hari kerja (1=Senin hingga 7=Minggu)</label>
                <input class="form-control" id="working_days" type="text" name="working_days" value="{{ old('working_days', $workingDays) }}" required>
                <label class="form-label" for="application_max_members">Maksimal anggota per pengajuan</label>
                <input class="form-control" id="application_max_members" type="number" name="application_max_members" min="1" max="100" value="{{ old('application_max_members', $applicationMaxMembers) }}" required>
                <div class="mt-3">
                    <button class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
        <div class="card">
            <h3>Surat Penerimaan</h3>
            <form method="POST" action="{{ route('hr.settings.letters') }}">
                @csrf @method('PUT')
                @foreach ($letterFields as $field => $label)
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" class="form-control" maxlength="255" required
                        value="{{ old($field, $letterValues[$field] ?? '') }}">
                    @error($field)<p class="text-danger">{{ $message }}</p>@enderror
                @endforeach
                <button class="btn btn-primary mt-3">Simpan pengaturan surat</button>
            </form>
        </div>
    </div>
    <div class="card mt-3">
        <h3>Fase 2</h3>
        <p>
            <x-badge label="Penguncian perangkat · Segera hadir" /> 
            <x-badge label="Deteksi fake GPS · Segera hadir" />
            <x-badge label="Peran pembimbing kampus · Segera hadir" /> 
            <x-badge label="TTE tersertifikasi · Segera hadir" />
        </p>
    </div>
@endsection