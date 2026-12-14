<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Enums\PlacementStatus;
use App\Models\Certificate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams certificate files from private storage for authorized controller callers and audits
 * downloads.
 */
class CertificateDownloadService
{
    /**
     * Bind the audit writer for private certificate downloads.
     *
     * @param AuditLogger $audit Audit writer for attributable domain operations.
     */
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Resolve a draft or issued final PDF, require its private file, and audit the download before
     * returning a no-store response with a sanitized filename.
     *
     * @param Certificate $certificate Certificate whose draft or final state is being used.
     * @param bool $draft Whether to stream the draft path instead of the issued final path.
     * @return StreamedResponse Inline response streaming the selected PDF.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function download(Certificate $certificate, bool $draft = false): StreamedResponse
    {
        abort_if($certificate->placement?->status === PlacementStatus::CANCELLED, 404, 'Penempatan dibatalkan.');
        $path = $draft ? $certificate->draft_path : $certificate->file_path;
        $disk = Storage::disk('local');
        abort_unless(($draft || $certificate->status === CertificateStatus::ISSUED) && $path && $disk->exists($path),
            404, 'Berkas sertifikat belum tersedia atau tidak ditemukan. Hubungi SDMK.');

        $this->audit->log($draft ? 'certificate_draft_downloaded' : 'certificate_downloaded',
            'certificates', $certificate->id, null, ['certificate_id' => $certificate->id]);
        $name = Str::limit(Str::slug($certificate->printed_name ?: 'peserta') ?: 'peserta', 80, '');
        $number = trim((string) preg_replace('/[^A-Za-z0-9.-]+/', '-', $certificate->number ?? ''), '-') ?: 'tanpa-nomor';
        $label = $draft ? 'Draft-Sertifikat' : 'Sertifikat-'.$number;

        return $disk->response($path, "{$label}-{$name}.pdf", ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
