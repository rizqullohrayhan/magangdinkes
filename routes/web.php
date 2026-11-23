<?php

use App\Http\Controllers\DecisionController;
use App\Http\Controllers\PublicController;
use App\Support\Captcha;
use Illuminate\Support\Facades\Route;

// ===== Publik =====
Route::get('/', fn () => view('public.landing'))->name('landing');
Route::get('/login', fn () => view('public.login'))->name('login');
Route::post('/login', [PublicController::class, 'login'])->name('login.submit');
Route::get('/ajukan-magang', fn () => view('public.apply'))->name('apply');
Route::post('/ajukan-magang', [PublicController::class, 'apply'])->name('apply.submit');
Route::get('/cek-status', fn () => view('public.status'))->name('status');
Route::post('/cek-status', [PublicController::class, 'status'])->name('status.submit');
Route::get('/verifikasi-sertifikat', fn () => view('public.verify'))->name('verify');
Route::post('/verifikasi-sertifikat', [PublicController::class, 'verify'])->name('verify.submit');
Route::get('/captcha/refresh', fn () => response()->json(['q' => Captcha::make()]))->name('captcha.refresh');

// ===== Aksi demo (ganti dengan controller/FormRequest sebenarnya) =====
Route::post('/decisions', DecisionController::class)->name('decisions.store');
Route::post('/demo/save', fn () => back()->with('status', 'Data tersimpan (contoh).'))->name('demo.save');

// ===== Area aplikasi per peran (tambahkan middleware auth + role:<nama> saat integrasi) =====
Route::prefix('sdmk')->name('hr.')->group(function () {
    Route::get('/', fn () => view('dashboard', ['role' => 'hr_admin']))->name('dashboard');
    Route::view('/pengajuan', 'hr.applications')->name('applications');
    Route::view('/penempatan', 'hr.placements')->name('placements');
    Route::view('/bidang', 'hr.fields')->name('fields');
    Route::view('/lokasi-presensi', 'hr.locations')->name('locations');
    Route::view('/komponen-nilai', 'hr.grading-components')->name('grading-components');
    Route::view('/rekap-kehadiran', 'hr.attendance-report')->name('attendance-report');
    Route::view('/pengajuan-sertifikat', 'hr.certificate-requests')->name('certificate-requests');
    Route::view('/pengaturan', 'hr.settings')->name('settings');
    Route::view('/audit-log', 'hr.audit-logs')->name('audit-logs');
});
Route::prefix('pembina')->name('sv.')->group(function () {
    Route::get('/', fn () => view('dashboard', ['role' => 'supervisor']))->name('dashboard');
    Route::view('/peserta', 'sv.interns')->name('interns');
    Route::view('/persetujuan/presensi-luar-radius', 'sv.outside-radius')->name('approvals.outside-radius');
    Route::view('/persetujuan/koreksi', 'sv.corrections')->name('approvals.corrections');
    Route::view('/persetujuan/izin', 'sv.leaves')->name('approvals.leaves');
    Route::view('/log-aktivitas', 'sv.activity-logs')->name('activity-logs');
    Route::view('/project', 'sv.projects')->name('projects');
    Route::view('/papan-tugas', 'sv.board')->name('board');
    Route::view('/penilaian', 'sv.evaluations')->name('evaluations');
});
Route::prefix('peserta')->name('in.')->group(function () {
    Route::get('/', fn () => view('dashboard', ['role' => 'intern']))->name('dashboard');
    Route::view('/presensi', 'in.attendance')->name('attendance');
    Route::view('/izin-sakit', 'in.leaves')->name('leaves');
    Route::view('/koreksi-presensi', 'in.corrections')->name('corrections');
    Route::view('/log-aktivitas', 'in.activity-logs')->name('activity-logs');
    Route::view('/tugas', 'in.tasks')->name('tasks');
    Route::view('/laporan-akhir', 'in.final-report')->name('final-report');
    Route::view('/sertifikat', 'in.certificate')->name('certificate');
});
Route::prefix('pimpinan')->name('ex.')->group(function () {
    Route::get('/', fn () => view('dashboard', ['role' => 'executive']))->name('dashboard');
    Route::view('/sertifikat', 'ex.certificates')->name('certificates');
});
