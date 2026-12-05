<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class CertificatePdfService
{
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
