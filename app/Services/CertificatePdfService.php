<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Models\Placement;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Str;

/**
 * Renders certificate drafts for CertificateWorkflowService using DomPDF and the public verification
 * route.
 */
class CertificatePdfService
{
    /**
     * Bind template resolution, signer settings for certificate generation.
     *
     * @param  SettingService  $settings  Source of persisted workflow settings.
     */
    public function __construct(
        private readonly SettingService $settings,
    ) {}

    /**
     * Render a browser-only preview using persisted certificate details when available, or temporary draft
     * details otherwise. This method does not create database rows or write files.
     *
     * @param  Placement  $placement  Placement whose participant and division data appear on the certificate.
     * @return string Rendered PDF bytes.
     *
     * @throws \Throwable If the PDF renderer cannot produce the document.
     */
    public function renderPreview(Placement $placement): string
    {
        abort_if($placement->status === \App\Enums\PlacementStatus::CANCELLED, 404, 'Penempatan dibatalkan.');
        $placement->loadMissing(['intern.user', 'subdivision.division']);
        $certificate = $placement->certificate()->first();

        if (! $certificate) {
            $certificate = new Certificate([
                'status' => CertificateStatus::Draft,
                'verification_code' => (string) Str::ulid(),
                'printed_name' => $placement->intern->user->name,
            ]);
        }

        $certificate->setRelation('placement', $placement);

        return $this->render($certificate);
    }

    /**
     * Build an A4 landscape PDF with a verification QR code and local PNG or JPEG logos no larger than 2
     * MiB, using the signer details shared with acceptance letters.
     *
     * @param  Certificate  $certificate  Certificate whose draft or final state is being used.
     * @return string Rendered PDF bytes.
     *
     * @throws \Throwable If the PDF renderer cannot produce the document.
     */
    public function render(Certificate $certificate): string
    {
        $certificate->loadMissing('placement.subdivision.division');
        $placement = $certificate->placement;
        $url = route('certificate.verify.code', $certificate->verification_code);
        $qr = (new SvgWriter)->write(new QrCode(data: $url, encoding: new Encoding('UTF-8'), errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: 180, margin: 8));

        $logos = [];
        foreach (glob(public_path('images/logos/*')) ?: [] as $path) {
            if (! is_file($path) || filesize($path) > 2 * 1024 * 1024) {
                continue;
            }
            $image = @getimagesize($path);
            if (in_array($image['mime'] ?? '', ['image/png', 'image/jpeg'], true)) {
                $logos[] = 'data:'.$image['mime'].';base64,'.base64_encode(file_get_contents($path));
            }
        }

        $background_path = public_path('img/certificate.png');
        $background_type = pathinfo($background_path, PATHINFO_EXTENSION);
        $background_data = file_get_contents($background_path);
        $background_base64 = 'data:image/'.$background_type.';base64,'.base64_encode($background_data);

        return Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'year' => ($certificate->issue_date ?? now())->format('Y'),
            'qr' => $qr->getDataUri(),
            'logos' => $logos,
            'name' => $certificate->printed_name,
            'nameTop' => 250,
            'background' => $background_base64,
            'division' => $placement->subdivision->division->name,
            'subdivision' => $placement->subdivision->name,
            'period' => $placement->start_date->translatedFormat('j F Y').' sampai '.$placement->end_date->translatedFormat('j F Y'),
            'issuedAt' => ($certificate->issue_date ?? now())->translatedFormat('j F Y'),
            'signerPosition' => $this->settings->getString('letter_signer_position'),
            'signature' => null,
            'signerName' => $this->settings->getString('letter_signer_name'),
            'signerNip' => $this->settings->getString('letter_signer_nip'),
        ])
            ->setPaper('a4', 'landscape')
            ->output();
    }
}
