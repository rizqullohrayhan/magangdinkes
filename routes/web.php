<?php

require __DIR__.'/email.php';

use App\Http\Controllers\AcceptanceLetterDownloadController;
use App\Http\Controllers\Auth\DemoImpersonationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BulkActionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\TaskLinkController;
use App\Http\Controllers\FinalReportProductController;
use App\Http\Controllers\Hr\AcceptanceLetterController;
use App\Http\Controllers\Hr\ApplicationController;
use App\Http\Controllers\Hr\ArchivedAccountController;
use App\Http\Controllers\Hr\AttendanceReportController;
use App\Http\Controllers\Hr\AuditLogController;
use App\Http\Controllers\Hr\CertificateController as HrCertificateController;
use App\Http\Controllers\Hr\EvaluationController;
use App\Http\Controllers\Hr\GeocodeController;
use App\Http\Controllers\Hr\LetterTemplateController;
use App\Http\Controllers\Hr\MasterDataController;
use App\Http\Controllers\Hr\PlacementController;
use App\Http\Controllers\Hr\PlacementOptionsController;
use App\Http\Controllers\Hr\SettingController;
use App\Http\Controllers\Intern\CertificateController as InternCertificateController;
use App\Http\Controllers\Intern\InternPortalController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Supervisor\SupervisorPortalController;
use App\Services\MasterDataService;
use App\Support\Captcha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public landing page, account session and password reset.
Route::get('/', [PublicController::class, 'landing'])->name('landing');
Route::get('/manifest.webmanifest', /** Describe the installable app using the configured name and public icons. */ function () {
    return response()->json([
        'name' => config('app.name'),
        'short_name' => config('app.name'),
        'lang' => 'id',
        'id' => './',
        'start_url' => './',
        'scope' => './',
        'display' => 'standalone',
        'background_color' => '#ffffff',
        'theme_color' => '#0e8a7d',
        'icons' => [
            ['src' => 'icons/icon-192x192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => 'icons/icon-512x512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ],
    ], headers: ['Content-Type' => 'application/manifest+json']);
})->name('pwa.manifest');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.submit');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/lupa-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/atur-ulang-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/atur-ulang-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');

// Public intake, application tracking and signed acceptance letter downloads.
Route::get('/ajukan-magang', [PublicController::class, 'applicationForm'])->name('apply');
Route::post('/ajukan-magang', [PublicController::class, 'apply'])->middleware('throttle:public-forms')->name('apply.submit');
Route::get('/surat-penerimaan/{letter}/unduh', [AcceptanceLetterDownloadController::class, 'publicFinal'])
    ->middleware(['signed', 'throttle:public-forms'])->name('acceptance-letters.public-download');
Route::get('/cek-status', [PublicController::class, 'statusForm'])->name('status');
Route::post('/cek-status', [PublicController::class, 'status'])->middleware('throttle:public-forms')->name('status.submit');
// Public verification by QR code or manual certificate number.
Route::get('/verifikasi-sertifikat/{verification_code}', [PublicController::class, 'verifyCertificateCode'])->middleware('throttle:certificate-verification')->name('certificate.verify.code');
Route::get('/verifikasi-sertifikat', [PublicController::class, 'verifyCertificateForm'])->name('verify');
Route::post('/verifikasi-sertifikat', [PublicController::class, 'verifyCertificate'])->middleware('throttle:certificate-verification')->name('verify.submit');
Route::get('/pilihan/institusi', [LookupController::class, 'institutions'])->middleware('throttle:60,1')->name('public.lookups.institutions');

// Application form helpers for quota display and session CAPTCHA refresh.
Route::get('/kuota-sub-bidang', [PublicController::class, 'quotaOptions'])->middleware('throttle:public-forms')->name('public.quota-options');
Route::get('/captcha/refresh', /** Generate a new math challenge and replace its session answer. */ fn () => response()->json(['q' => Captcha::make()]))->name('captcha.refresh');

// Authenticated local demo account switch guarded by DemoImpersonationRequest.
Route::middleware('auth')->post('/akun-demo/beralih', DemoImpersonationController::class)
    ->name('auth.demo-impersonate');

// SDMK back office for application, placement and certificate workflows.
Route::prefix('sdmk')->name('hr.')->middleware(['auth', 'role:hr_admin'])->group(/** Register the routes available to authenticated hr_admin users. */ function (): void {
    require __DIR__.'/profile.php';
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/geocode', [GeocodeController::class, 'index'])->middleware('throttle:geocode')->name('geocode');
    Route::get('/pilihan/pengguna-audit', [LookupController::class, 'auditUsers'])->middleware('throttle:60,1')->name('lookups.audit-users');
    Route::get('/pilihan/pembimbing-penempatan', [LookupController::class, 'placementSupervisors'])->middleware('throttle:60,1')->name('lookups.placement-supervisors');
    Route::get('/pilihan/pembimbing-pengajuan', [LookupController::class, 'applicationSupervisors'])->middleware('throttle:60,1')->name('lookups.application-supervisors');
    Route::get('/pilihan/pembimbing-sub-bidang', [LookupController::class, 'subdivisionSupervisors'])->middleware('throttle:60,1')->name('lookups.subdivision-supervisors');
    // Application review, per-member decisions and cover letter access.
    Route::get('/pengajuan', [ApplicationController::class, 'index'])->name('applications');
    Route::get('/pengajuan/data', [ApplicationController::class, 'data'])->name('applications.data');
    Route::post('/pengajuan/bulk', [ApplicationController::class, 'bulkReject'])->middleware('throttle:bulk-actions')->name('applications.bulk');
    Route::post('/pengajuan/bulk-accept', [ApplicationController::class, 'bulkAccept'])->middleware('throttle:bulk-actions')->name('applications.bulk-accept');
    Route::get('/pengajuan/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::get('/pengajuan/{application}/surat', [ApplicationController::class, 'downloadCoverLetter'])->name('applications.cover-letter');
    Route::post('/pengajuan/{application}/terima', [ApplicationController::class, 'accept'])->name('applications.accept');
    Route::post('/pengajuan/{application}/tolak', [ApplicationController::class, 'reject'])->name('applications.reject');
    Route::get('/sertifikat/{certificate}/unduh', [HrCertificateController::class, 'download'])->name('certificates.download');
    // Placement listings and date-dependent reassignment options.
    Route::get('/penempatan', [PlacementController::class, 'index'])->name('placements');
    Route::get('/penempatan/data', [PlacementController::class, 'data'])->name('placements.data');
    Route::get('/penempatan/options', PlacementOptionsController::class)->name('placement-options');
    Route::put('/penempatan/{placement}', [PlacementController::class, 'update'])->name('placements.update');
    Route::post('/penempatan/{placement}/batalkan', [PlacementController::class, 'cancel'])->name('placements.cancel');
    Route::get('/akun/arsip', [ArchivedAccountController::class, 'index'])->name('accounts.archived');
    Route::post('/akun/arsip/{account}/restore', [ArchivedAccountController::class, 'restore'])
        ->whereNumber('account')->name('accounts.restore');

    foreach (array_keys(MasterDataService::ARCHIVABLE) as $resource) {
        Route::post("/master/{$resource}/{record}/restore", [MasterDataController::class, 'restore'])
            ->whereNumber('record')->defaults('resource', $resource)->name("master.{$resource}.restore");
    }

    foreach (['divisions', 'subdivisions'] as $resource) {
        Route::post("/master/{$resource}/{record}/restore-children", [MasterDataController::class, 'restoreChildren'])
            ->whereNumber('record')->defaults('resource', $resource)->name("master.{$resource}.restore-children");
    }

    // Register identical master data endpoints with a resource key for each model.
    Route::get('/master/renstra/template', [MasterDataController::class, 'renstraTemplate'])->name('master.renstra.template');
    Route::post('/master/renstra/import', [MasterDataController::class, 'importRenstra'])->name('master.renstra.import');
    Route::get('/master/supervisors/template', [MasterDataController::class, 'supervisorTemplate'])->name('master.supervisors.template');
    Route::post('/master/supervisors/import', [MasterDataController::class, 'importSupervisors'])->name('master.supervisors.import');
    foreach (['divisions', 'subdivisions', 'quotas', 'institutions', 'supervisors', 'locations', 'grade-components', 'renstra'] as $resource) {
        Route::get("/master/{$resource}", [MasterDataController::class, 'index'])->defaults('resource', $resource)->name("master.{$resource}.index");
        Route::post("/master/{$resource}", [MasterDataController::class, 'store'])->defaults('resource', $resource)->name("master.{$resource}.store");
        Route::put("/master/{$resource}/{record}", [MasterDataController::class, 'update'])->defaults('resource', $resource)->name("master.{$resource}.update");
        Route::delete("/master/{$resource}/{record}", [MasterDataController::class, 'destroy'])->defaults('resource', $resource)->name("master.{$resource}.destroy");
    }
    // Attendance report table and CSV export.
    Route::get('/rekap-kehadiran', [AttendanceReportController::class, 'index'])->name('attendance-report');
    Route::get('/rekap-kehadiran/data', [AttendanceReportController::class, 'data'])->name('attendance-report.data');
    Route::get('/rekap-kehadiran/export', [AttendanceReportController::class, 'export'])->name('attendance-report.export');
    // Draft generation, numbered certificate issuance and revocation.
    Route::get('/pengajuan-sertifikat', [HrCertificateController::class, 'index'])->name('certificate-requests');
    Route::get('/pengajuan-sertifikat/data', [HrCertificateController::class, 'data'])->name('certificates.data');
    Route::post('/pengajuan-sertifikat/massal', [HrCertificateController::class, 'bulk'])->middleware('throttle:bulk-actions')->name('certificates.bulk');
    Route::post('/pengajuan-sertifikat/{placement}', [HrCertificateController::class, 'create'])->name('certificates.create');
    Route::get('/sertifikat/preview/{placement}', [HrCertificateController::class, 'preview'])->middleware('throttle:10,1')->name('certificates.preview');
    Route::get('/sertifikat/{certificate}/draft', [HrCertificateController::class, 'draft'])->name('certificates.draft');
    Route::post('/sertifikat/{certificate}/draft', [HrCertificateController::class, 'regenerate'])->name('certificates.regenerate');
    Route::get('/sertifikat/{certificate}/unggah', [HrCertificateController::class, 'issueForm'])->name('certificates.issue-form');
    Route::post('/sertifikat/{certificate}/unggah', [HrCertificateController::class, 'issue'])->name('certificates.issue');
    Route::post('/sertifikat/{certificate}/cabut', [HrCertificateController::class, 'revoke'])->name('certificates.revoke');
    // Acceptance letter drafting, signed PDF upload and template management.
    Route::get('/surat-penerimaan', [AcceptanceLetterController::class, 'index'])->name('acceptance-letters.index');
    Route::get('/surat-penerimaan/data', [AcceptanceLetterController::class, 'data'])->name('acceptance-letters.data');
    Route::post('/surat-penerimaan/pengajuan/{application}/draft', [AcceptanceLetterController::class, 'generate'])->name('acceptance-letters.generate');
    Route::get('/surat-penerimaan/{letter}/draft', [AcceptanceLetterDownloadController::class, 'draft'])->name('acceptance-letters.draft');
    Route::get('/surat-penerimaan/{letter}/final', [AcceptanceLetterDownloadController::class, 'final'])->name('acceptance-letters.final');
    Route::get('/surat-penerimaan/{letter}/unggah', [AcceptanceLetterController::class, 'issueForm'])->name('acceptance-letters.issue-form');
    Route::post('/surat-penerimaan/{letter}/unggah', [AcceptanceLetterController::class, 'issue'])->name('acceptance-letters.issue');
    Route::get('/template-surat', [LetterTemplateController::class, 'index'])->name('letter-templates.index');
    Route::post('/template-surat', [LetterTemplateController::class, 'store'])->name('letter-templates.store');
    Route::delete('/template-surat/aktif', [LetterTemplateController::class, 'restore'])->name('letter-templates.restore');
    Route::put('/pengaturan/surat', [SettingController::class, 'updateLetters'])->name('settings.letters');
    // Workflow settings, audit inspection and locked evaluation maintenance.
    Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-logs');
    Route::get('/audit-log/data', [AuditLogController::class, 'data'])->name('audit-logs.data');
    Route::get('/audit-log/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    Route::get('/penilaian', [EvaluationController::class, 'index'])->name('evaluations');
    Route::get('/penilaian/{evaluation}/formulir', \App\Http\Controllers\AssessmentFormController::class)
        ->can('downloadForm', 'evaluation')->name('evaluations.download');
    Route::get('/penilaian/{evaluation}/logbook', \App\Http\Controllers\LogbookController::class)
        ->can('downloadForm', 'evaluation')->name('logbook.download');
    Route::post('/penilaian/{evaluation}/buka-kunci', [EvaluationController::class, 'unlock'])->name('evaluations.unlock');
});

// Preserve legacy supervisor bookmarks and their original query strings.
Route::get('/pembina/{any?}', /** Permanently redirect the old path and preserve the query string. */ function (Request $request) {
    $suffix = substr($request->getPathInfo(), strlen('/pembina'));
    $query = $request->server('QUERY_STRING');

    return redirect('/pembimbing'.$suffix.($query ? '?'.$query : ''), 301);
})->where('any', '.*');

// Pembimbing portal for assigned placements, projects, tasks and evaluations.
Route::prefix('pembimbing')->name('sv.')->middleware(['auth', 'role:supervisor'])->group(/** Register the routes available to authenticated supervisors. */ function (): void {
    require __DIR__.'/profile.php';
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/peserta', [SupervisorPortalController::class, 'interns'])->name('interns');
    // Review attendance, corrections and leave through placement-scoped controllers.
    Route::get('/persetujuan/presensi-luar-radius', [SupervisorPortalController::class, 'outsideRadius'])->name('approvals.outside-radius');
    Route::get('/persetujuan/presensi-luar-radius/data', [SupervisorPortalController::class, 'outsideRadiusData'])->name('approvals.outside-radius.data');
    Route::get('/persetujuan/presensi-luar-radius/{attendance}/foto/{type}', [SupervisorPortalController::class, 'attendancePhoto'])->name('approvals.attendance-photo');
    Route::post('/persetujuan/presensi-luar-radius/{attendance}', [SupervisorPortalController::class, 'decideAttendance'])->name('approvals.attendance');
    Route::get('/persetujuan/koreksi', [SupervisorPortalController::class, 'corrections'])->name('approvals.corrections');
    Route::get('/persetujuan/koreksi/data', [SupervisorPortalController::class, 'correctionsData'])->name('approvals.corrections.data');
    Route::post('/persetujuan/koreksi/{correction}', [SupervisorPortalController::class, 'decideCorrection'])->name('approvals.correction');
    Route::get('/persetujuan/izin', [SupervisorPortalController::class, 'leaves'])->name('approvals.leaves');
    Route::get('/persetujuan/izin/data', [SupervisorPortalController::class, 'leavesData'])->name('approvals.leaves.data');
    Route::get('/persetujuan/izin/{leave}/lampiran', [SupervisorPortalController::class, 'leaveAttachment'])->name('approvals.leave-attachment');
    Route::post('/persetujuan/izin/{leave}', [SupervisorPortalController::class, 'decideLeave'])->name('approvals.leave');
    Route::get('/log-aktivitas', [SupervisorPortalController::class, 'activityLogs'])->name('activity-logs');
    Route::get('/log-aktivitas/data', [SupervisorPortalController::class, 'activityLogsData'])->name('activity-logs.data');
    Route::post('/log-aktivitas/{log}', [SupervisorPortalController::class, 'decideActivityLog'])->name('activity-logs.decision');
    // Expose throttled bulk decisions only for the supported supervisor modules.
    foreach (['activity-logs', 'outside-radius', 'corrections', 'leaves'] as $module) {
        Route::post("/aksi-massal/{$module}", BulkActionController::class)->defaults('module', $module)->middleware('throttle:bulk-actions')->name("bulk.{$module}");
    }
    // Review the latest final report and fetch private submitted artifacts.
    Route::get('/laporan-akhir', [SupervisorPortalController::class, 'finalReports'])->name('final-reports');
    Route::get('/laporan-akhir/{report}/file', [SupervisorPortalController::class, 'finalReportFile'])->name('final-reports.file');
    Route::post('/laporan-akhir/{report}', [SupervisorPortalController::class, 'decideFinalReport'])->name('final-reports.decision');
    // Project membership and task management for the supervisor portal.
    Route::get('/pilihan/renstra', [LookupController::class, 'renstra'])->middleware('throttle:60,1')->name('lookups.renstra');
    Route::get('/project/{project}/pilihan/penempatan', [LookupController::class, 'projectPlacements'])->middleware('throttle:60,1')->name('lookups.project-placements');
    Route::get('/project', [SupervisorPortalController::class, 'projects'])->name('projects');
    Route::post('/project', [SupervisorPortalController::class, 'storeProject'])->name('projects.store');
    Route::put('/project/{project}', [SupervisorPortalController::class, 'updateProject'])->name('projects.update');
    Route::delete('/project/{project}', [SupervisorPortalController::class, 'deleteProject'])->name('projects.destroy');
    Route::post('/project/{project}/members', [SupervisorPortalController::class, 'addMember'])->name('projects.members.store');
    Route::delete('/project/{project}/members/{placement}', [SupervisorPortalController::class, 'removeMember'])->name('projects.members.destroy');
    Route::post('/project/{project}/tasks', [SupervisorPortalController::class, 'storeTask'])->name('projects.tasks.store');
    Route::put('/project/{project}/tasks/{task}', [SupervisorPortalController::class, 'updateTask'])->name('projects.tasks.update');
    Route::delete('/project/{project}/tasks/{task}', [SupervisorPortalController::class, 'deleteTask'])->name('projects.tasks.destroy');
    Route::post('/project/{project}/tasks/{task}/comments', [SupervisorPortalController::class, 'commentTask'])->name('projects.tasks.comments.store');
    // Assigned task board and shared task-link actions.
    Route::get('/papan-tugas', [SupervisorPortalController::class, 'board'])->name('board');
    Route::put('/papan-tugas/{task}', [SupervisorPortalController::class, 'moveTask'])->name('board.move');
    Route::post('/papan-tugas/{task}/tautan', [TaskLinkController::class, 'store'])->name('tasks.links.store');
    Route::delete('/papan-tugas/{task}/tautan/{link}', [TaskLinkController::class, 'destroy'])->name('tasks.links.destroy');
    Route::get('/laporan-akhir/produk/{product}/unduh', [FinalReportProductController::class, 'download'])->name('final-report-products.download');
    Route::post('/papan-tugas/{task}/comments', [SupervisorPortalController::class, 'commentAssignedTask'])->name('board.comments.store');
    Route::get('/penilaian', [SupervisorPortalController::class, 'evaluations'])->name('evaluations');
    Route::get('/penilaian/{evaluation}/formulir', \App\Http\Controllers\AssessmentFormController::class)
        ->can('downloadForm', 'evaluation')->name('evaluations.download');
    Route::get('/penilaian/{evaluation}/logbook', \App\Http\Controllers\LogbookController::class)
        ->can('downloadForm', 'evaluation')->name('logbook.download');
    Route::get('/penilaian/{placement}', [SupervisorPortalController::class, 'editEvaluation'])->name('evaluations.edit');
    Route::put('/penilaian/{placement}', [SupervisorPortalController::class, 'saveEvaluation'])->name('evaluations.update');
    Route::post('/penilaian/{placement}/kunci', [SupervisorPortalController::class, 'lockEvaluation'])->name('evaluations.lock');
});

// Intern portal for placement attendance, work records and issued document access.
Route::prefix('peserta')->name('in.')->middleware(['auth', 'role:intern'])->group(/** Register the routes available to authenticated interns. */ function (): void {
    require __DIR__.'/profile.php';
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/surat-penerimaan/{letter}/unduh', [AcceptanceLetterDownloadController::class, 'final'])->name('acceptance-letters.final');
    // Attendance entry, single-use camera tokens, history and private photo downloads.
    Route::get('/penilaian/{evaluation}/formulir', \App\Http\Controllers\AssessmentFormController::class)
        ->can('downloadForm', 'evaluation')->name('evaluations.download');
    Route::get('/penilaian/{evaluation}/logbook', \App\Http\Controllers\LogbookController::class)
        ->can('downloadForm', 'evaluation')->name('logbook.download');
    Route::get('/riwayat-penempatan', [InternPortalController::class, 'placementHistory'])->name('placements.history');
    Route::get('/riwayat-penempatan/{placement}', [InternPortalController::class, 'placementHistoryShow'])->name('placements.history.show');
    Route::get('/presensi', [InternPortalController::class, 'attendance'])->name('attendance');
    Route::get('/presensi/data', [InternPortalController::class, 'attendanceData'])->name('attendance.data');
    Route::post('/presensi/kamera/{type}', [InternPortalController::class, 'captureToken'])
        ->whereIn('type', ['in', 'out'])->middleware('throttle:20,1')->name('attendance.capture-token');
    Route::post('/presensi/masuk', [InternPortalController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/presensi/pulang', [InternPortalController::class, 'checkOut'])->name('attendance.check-out');
    Route::get('/presensi/{attendance}/foto/{type}', [InternPortalController::class, 'attendancePhoto'])->name('attendance.photo');
    // Leave, correction and activity log submissions from the active placement.
    Route::get('/izin-sakit', [InternPortalController::class, 'leaves'])->name('leaves');
    Route::get('/izin-sakit/data', [InternPortalController::class, 'leavesData'])->name('leaves.data');
    Route::post('/izin-sakit', [InternPortalController::class, 'storeLeave'])->name('leaves.store');
    Route::get('/izin-sakit/{leave}/lampiran', [InternPortalController::class, 'leaveAttachment'])->name('leaves.attachment');
    Route::get('/koreksi-presensi', [InternPortalController::class, 'corrections'])->name('corrections');
    Route::get('/koreksi-presensi/data', [InternPortalController::class, 'correctionsData'])->name('corrections.data');
    Route::post('/koreksi-presensi/{attendance}', [InternPortalController::class, 'storeCorrection'])->name('corrections.store');
    Route::get('/pilihan/tugas', [InternPortalController::class, 'activityTaskLookup'])->middleware('throttle:60,1')->name('lookups.tasks');
    Route::get('/log-aktivitas', [InternPortalController::class, 'activityLogs'])->name('activity-logs');
    Route::get('/log-aktivitas/data', [InternPortalController::class, 'activityLogsData'])->name('activity-logs.data');
    Route::post('/log-aktivitas', [InternPortalController::class, 'storeActivityLog'])->name('activity-logs.store');
    Route::put('/log-aktivitas/{log}', [InternPortalController::class, 'updateActivityLog'])->name('activity-logs.update');
    Route::delete('/log-aktivitas/{log}', [InternPortalController::class, 'deleteActivityLog'])->name('activity-logs.destroy');
    // Assigned work, progress updates and task links.
    Route::get('/tugas', [InternPortalController::class, 'tasks'])->name('tasks');
    Route::put('/tugas/{task}', [InternPortalController::class, 'updateTask'])->name('tasks.update');
    Route::post('/tugas/{task}/tautan', [TaskLinkController::class, 'store'])->name('tasks.links.store');
    Route::delete('/tugas/{task}/tautan/{link}', [TaskLinkController::class, 'destroy'])->name('tasks.links.destroy');
    // Final report and product submissions, with private file downloads.
    Route::post('/laporan-akhir/produk', [FinalReportProductController::class, 'store'])->name('final-report-products.store');
    Route::put('/laporan-akhir/produk/{product}', [FinalReportProductController::class, 'update'])->name('final-report-products.update');
    Route::delete('/laporan-akhir/produk/{product}', [FinalReportProductController::class, 'destroy'])->name('final-report-products.destroy');
    Route::get('/laporan-akhir/produk/{product}/unduh', [FinalReportProductController::class, 'download'])->name('final-report-products.download');
    Route::get('/laporan-akhir', [InternPortalController::class, 'finalReport'])->name('final-report');
    Route::post('/laporan-akhir', [InternPortalController::class, 'uploadFinalReport'])->name('final-report.store');
    Route::get('/laporan-akhir/{report}/unduh', [InternPortalController::class, 'downloadFinalReport'])->name('final-report.download');
    Route::get('/sertifikat', [InternCertificateController::class, 'index'])->name('certificate');
    Route::get('/sertifikat/{certificate}/unduh', [InternCertificateController::class, 'download'])->name('certificate.download');
});

// Executive dashboard and read-only certificate register.
Route::prefix('pimpinan')->name('ex.')->middleware(['auth', 'role:executive'])->group(/** Register the read-only executive register and dashboard routes. */ function (): void {
    require __DIR__.'/profile.php';
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/daftar-sertifikat', [HrCertificateController::class, 'index'])->name('certificate-register');
    Route::get('/daftar-sertifikat/data', [HrCertificateController::class, 'data'])->name('certificate-register.data');
});
