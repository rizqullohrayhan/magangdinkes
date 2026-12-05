<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateDownloadService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function download(Certificate $certificate, bool $draft = false): StreamedResponse
    {
        $path = $draft ? $certificate->draft_path : $certificate->file_path;
        $disk = Storage::disk('local');
        abort_unless(($draft || $certificate->status === CertificateStatus::ISSUED) && $path && $disk->exists($path),
            404, 'Berkas sertifikat belum tersedia atau tidak ditemukan. Hubungi SDMK.');

        $this->audit->log($draft ? 'certificate_draft_downloaded' : 'certificate_downloaded',
            'certificates', $certificate->id, null, ['certificate_id' => $certificate->id]);
        $name = Str::limit(Str::slug($certificate->printed_name ?: 'peserta') ?: 'peserta', 80, '');
        $number = trim((string) preg_replace('/[^A-Za-z0-9.-]+/', '-', $certificate->number ?? ''), '-') ?: 'tanpa-nomor';
        $label = $draft ? 'Draft-Sertifikat' : 'Sertifikat-'.$number;

        return $disk->download($path, "{$label}-{$name}.pdf", ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
    }
}
