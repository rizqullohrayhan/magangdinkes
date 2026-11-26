<?php

use App\Http\Controllers\Auth\DemoImpersonationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DecisionController;
use App\Http\Controllers\Hr\AuditLogController;
use App\Http\Controllers\Hr\ApplicationController;
use App\Http\Controllers\Hr\MasterDataController;
use App\Http\Controllers\Hr\PlacementController;
use App\Http\Controllers\Hr\PlacementOptionsController;
use App\Http\Controllers\Hr\SettingController;
use App\Http\Controllers\Intern\InternPortalController;
use App\Http\Controllers\PublicController;
use App\Support\Captcha;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing'])->name('landing');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.submit');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/lupa-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/atur-ulang-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/atur-ulang-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');

Route::get('/ajukan-magang', [PublicController::class, 'applicationForm'])->name('apply');
Route::post('/ajukan-magang', [PublicController::class, 'apply'])->middleware('throttle:public-forms')->name('apply.submit');
Route::get('/cek-status', [PublicController::class, 'statusForm'])->name('status');
Route::post('/cek-status', [PublicController::class, 'status'])->middleware('throttle:public-forms')->name('status.submit');
Route::view('/verifikasi-sertifikat', 'public.verify')->name('verify');
Route::post('/verifikasi-sertifikat', [PublicController::class, 'verifyCertificate'])->middleware('throttle:public-forms')->name('verify.submit');
Route::get('/kuota-sub-bidang', [PublicController::class, 'quotaOptions'])->middleware('throttle:public-forms')->name('public.quota-options');
Route::get('/captcha/refresh', fn () => response()->json(['q' => Captcha::make()]))->name('captcha.refresh');

Route::middleware('auth')->post('/demo/impersonate', DemoImpersonationController::class)
    ->name('demo.impersonate');
Route::post('/decisions', DecisionController::class)
    ->middleware(['auth', 'role:hr_admin,supervisor,executive'])->name('decisions.store');

Route::prefix('sdmk')->name('hr.')->middleware(['auth', 'role:hr_admin'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/pengajuan', [ApplicationController::class, 'index'])->name('applications');
    Route::get('/pengajuan/{application}/surat', [ApplicationController::class, 'downloadCoverLetter'])->name('applications.cover-letter');
    Route::post('/pengajuan/{application}/terima', [ApplicationController::class, 'accept'])->name('applications.accept');
    Route::post('/pengajuan/{application}/tolak', [ApplicationController::class, 'reject'])->name('applications.reject');
    Route::get('/penempatan', [PlacementController::class, 'index'])->name('placements');
    Route::get('/penempatan/options', PlacementOptionsController::class)->name('placement-options');
    Route::put('/penempatan/{placement}', [PlacementController::class, 'update'])->name('placements.update');
    Route::post('/penempatan/{placement}/batalkan', [PlacementController::class, 'cancel'])->name('placements.cancel');
    foreach (['divisions', 'subdivisions', 'quotas', 'institutions', 'supervisors', 'locations', 'grade-components'] as $resource) {
        Route::get("/master/{$resource}", [MasterDataController::class, 'index'])->defaults('resource', $resource)->name("master.{$resource}.index");
        Route::post("/master/{$resource}", [MasterDataController::class, 'store'])->defaults('resource', $resource)->name("master.{$resource}.store");
        Route::put("/master/{$resource}/{record}", [MasterDataController::class, 'update'])->defaults('resource', $resource)->name("master.{$resource}.update");
        Route::delete("/master/{$resource}/{record}", [MasterDataController::class, 'destroy'])->defaults('resource', $resource)->name("master.{$resource}.destroy");
    }
    Route::view('/rekap-kehadiran', 'hr.attendance-report')->name('attendance-report');
    Route::view('/pengajuan-sertifikat', 'hr.certificate-requests')->name('certificate-requests');
    Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-logs');
});

Route::prefix('pembina')->name('sv.')->middleware(['auth', 'role:supervisor'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::view('/peserta', 'sv.interns')->name('interns');
    Route::view('/persetujuan/presensi-luar-radius', 'sv.outside-radius')->name('approvals.outside-radius');
    Route::view('/persetujuan/koreksi', 'sv.corrections')->name('approvals.corrections');
    Route::view('/persetujuan/izin', 'sv.leaves')->name('approvals.leaves');
    Route::view('/log-aktivitas', 'sv.activity-logs')->name('activity-logs');
    Route::view('/project', 'sv.projects')->name('projects');
    Route::view('/papan-tugas', 'sv.board')->name('board');
    Route::view('/penilaian', 'sv.evaluations')->name('evaluations');
});

Route::prefix('peserta')->name('in.')->middleware(['auth', 'role:intern'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/presensi', [InternPortalController::class, 'attendance'])->name('attendance');
    Route::post('/presensi/masuk', [InternPortalController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/presensi/pulang', [InternPortalController::class, 'checkOut'])->name('attendance.check-out');
    Route::get('/presensi/{attendance}/foto/{type}', [InternPortalController::class, 'attendancePhoto'])->name('attendance.photo');
    Route::get('/izin-sakit', [InternPortalController::class, 'leaves'])->name('leaves');
    Route::post('/izin-sakit', [InternPortalController::class, 'storeLeave'])->name('leaves.store');
    Route::get('/izin-sakit/{leave}/lampiran', [InternPortalController::class, 'leaveAttachment'])->name('leaves.attachment');
    Route::get('/koreksi-presensi', [InternPortalController::class, 'corrections'])->name('corrections');
    Route::post('/koreksi-presensi/{attendance}', [InternPortalController::class, 'storeCorrection'])->name('corrections.store');
    Route::get('/log-aktivitas', [InternPortalController::class, 'activityLogs'])->name('activity-logs');
    Route::post('/log-aktivitas', [InternPortalController::class, 'storeActivityLog'])->name('activity-logs.store');
    Route::put('/log-aktivitas/{log}', [InternPortalController::class, 'updateActivityLog'])->name('activity-logs.update');
    Route::delete('/log-aktivitas/{log}', [InternPortalController::class, 'deleteActivityLog'])->name('activity-logs.destroy');
    Route::get('/tugas', [InternPortalController::class, 'tasks'])->name('tasks');
    Route::put('/tugas/{task}', [InternPortalController::class, 'updateTask'])->name('tasks.update');
    Route::get('/laporan-akhir', [InternPortalController::class, 'finalReport'])->name('final-report');
    Route::post('/laporan-akhir', [InternPortalController::class, 'uploadFinalReport'])->name('final-report.store');
    Route::get('/laporan-akhir/{report}/unduh', [InternPortalController::class, 'downloadFinalReport'])->name('final-report.download');
    Route::view('/sertifikat', 'in.certificate')->name('certificate');
});

Route::prefix('pimpinan')->name('ex.')->middleware(['auth', 'role:executive'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::view('/sertifikat', 'ex.certificates')->name('certificates');
});
