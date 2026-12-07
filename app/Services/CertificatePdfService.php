<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * Renders certificate drafts for CertificateWorkflowService using DomPDF and the public verification
 * route.
 */
class CertificatePdfService
{
    /**
     * Build an A4 landscape PDF with a verification QR code and local PNG or JPEG logos no larger than 2
     * MiB. Load missing placement relations and return the rendered bytes.
     *
     * @param Certificate $certificate Certificate whose draft or final state is being used.
     * @return string Rendered PDF bytes.
     */
    public function render(Certificate $certificate): string
    {
        $certificate->loadMissing('placement.subdivision.division');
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

        return Pdf::loadView('certificates.pdf', ['certificate' => $certificate, 'qr' => $qr->getDataUri(), 'logos' => $logos])
            ->setPaper('a4', 'landscape')->output();
    }
}
