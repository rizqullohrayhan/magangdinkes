<?php

namespace App\Http\Controllers\Hr;

use App\Enums\CertificateStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Placement;
use App\Services\AuditLogger;
use App\Services\CertificateWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Certificate::class);
        $eligible = Placement::query()->with(['intern.user', 'subdivision.division', 'evaluation', 'finalReports', 'certificate'])->latest('start_date')->get();

        return view('hr.certificate-requests', ['placements' => $eligible, 'statuses' => CertificateStatus::cases()]);
    }

    public function download(Certificate $certificate, AuditLogger $audit): StreamedResponse
    {
        Gate::authorize('downloadForHr', $certificate);
        abort_unless($certificate->status === CertificateStatus::ISSUED && filled($certificate->file_path), 404, 'Berkas sertifikat belum tersedia.');
        $disk = Storage::disk('local');
        if (! $disk->exists($certificate->file_path)) {
            Log::warning('Issued certificate file is missing.', ['certificate_id' => $certificate->id, 'file_path' => $certificate->file_path]);
            abort(404, 'Berkas sertifikat tidak ditemukan. Silakan hubungi SDMK.');
        }
        $audit->log('certificate_downloaded', 'certificates', $certificate->id, null, ['certificate_id' => $certificate->id]);
        $number = trim((string) preg_replace('/[^A-Za-z0-9.-]+/', '-', (string) ($certificate->number ?: 'tanpa-nomor')), '-') ?: 'tanpa-nomor';
        $name = Str::slug($certificate->printed_name ?: 'peserta') ?: 'peserta';

        return $disk->download($certificate->file_path, "Sertifikat-{$number}-{$name}.pdf", ['Content-Type' => 'application/pdf']);
    }

    public function request(Placement $placement, CertificateWorkflowService $workflow)
    {
        Gate::authorize('request', Certificate::class);
        $workflow->request($placement, request()->user());

        return back()->with('status', 'Pengajuan sertifikat dikirim ke antrean pimpinan.');
    }

    public function revoke(Request $request, Certificate $certificate, CertificateWorkflowService $workflow)
    {
        Gate::authorize('revoke', $certificate);
        $data = $request->validate(['revocation_reason' => ['required', 'string', 'max:2000']]);
        $workflow->revoke($certificate, $data['revocation_reason']);

        return back()->with('status', 'Sertifikat dicabut.');
    }
}
