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

        return Pdf::loadView('certificates.pdf', ['certificate' => $certificate, 'qr' => $qr->getDataUri()])
            ->setPaper('a4', 'landscape')->output();
    }
}
