@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
    <x-page-title title="Pengaturan" />
    <div class="row row-cols-1 row-cols-md-2 g-3">
        <div class="card">
            <h3>Aturan Presensi</h3>
            <form method="POST" action="{{ route('hr.settings.update') }}">@csrf @method('PUT')
                <label class="form-label" for="min_attendance_percent">Ambang kehadiran minimal (%)</label>
                <input class="form-control" id="min_attendance_percent" type="number" name="min_attendance_percent" min="0" max="100" value="{{ old('min_attendance_percent', $minAttendancePercent) }}" required>
                <label class="form-label" for="check_in_time">Jam masuk</label><input class="form-control" id="check_in_time" type="time" name="check_in_time" value="{{ old('check_in_time', $checkInTime) }}" required>
                <label class="form-label" for="late_tolerance_minutes">Toleransi terlambat (menit)</label>
                <input class="form-control" id="late_tolerance_minutes" type="number" name="late_tolerance_minutes" min="0" max="180" value="{{ old('late_tolerance_minutes', $lateToleranceMinutes) }}" required>
                <label class="form-label" for="photo_retention_days">Masa simpan foto presensi (hari)</label>
                <input class="form-control" id="photo_retention_days" type="number" name="photo_retention_days" min="30" max="3650" value="{{ old('photo_retention_days', $photoRetentionDays) }}" required>
                <label class="form-label" for="working_days">Hari kerja (1=Senin hingga 7=Minggu)</label>
                <input class="form-control" id="working_days" type="text" name="working_days" value="{{ old('working_days', $workingDays) }}" required>
                <div class="mt-3">
                    <button class="btn btn-primary">Simpan</button>
                </div>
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