{{-- <!doctype html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;text-align:center;padding:55px;border:8px double #1b5e83;color:#18384a}h1{font-size:34px;margin:12px}h2{font-size:27px;margin:22px}.muted{color:#526773}.number{font-size:17px;margin-top:30px}.qr{position:absolute;right:50px;bottom:35px;width:130px}</style></head><body>
@foreach ($logos as $logo)
    <img src="{{ $logo }}" alt="" style="height:55px; margin:0 8px">
@endforeach
<p>Dinas Kesehatan Provinsi Jawa Timur</p><h1>SERTIFIKAT MAGANG</h1><p>diberikan kepada</p><h2>{{ $certificate->printed_name }}</h2>
<p>Telah menyelesaikan kegiatan magang pada {{ $certificate->placement->subdivision->division->name }} — {{ $certificate->placement->subdivision->name }}</p>
<p>Periode {{ $certificate->placement->start_date->translatedFormat('j F Y') }} sampai {{ $certificate->placement->end_date->translatedFormat('j F Y') }}</p>
<p class="number">Nomor: {{ $certificate->status === \App\Enums\CertificateStatus::Draft ? '........' : $certificate->number }}</p><img class="qr" src="{{ $qr }}" alt="QR verifikasi sertifikat">@if ($certificate->status === \App\Enums\CertificateStatus::Draft)<p class="muted">DRAFT</p>@endif</body></html> --}}

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat Magang - {{ $name }}</title>
    <style>
        @page { margin: 0; size: 842pt 595pt; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { width: 842pt; height: 595pt; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #111; }

        /* Template kosong sebagai background penuh (A4 landscape = 842 x 595 pt) */
        .bg { position: absolute; top: 0; left: 0; width: 842pt; height: 595pt; }

        /* Semua teks dinamis: lebar penuh halaman, rata tengah */
        .t { position: absolute; left: 0; width: 842pt; text-align: center; }

        .name {
            top: {{ $nameTop ?? 241 }}pt;
            font-family: 'Times-Roman', 'DejaVu Serif', serif;
            font-weight: bold;
            color: #C99A3E;           /* emas (dompdf tidak mendukung gradient pada teks) */
            line-height: 40pt;
            /* font menyusut otomatis untuk nama panjang */
            font-size: {{ mb_strlen($name) > 32 ? 26 : (mb_strlen($name) > 26 ? 30 : 34) }}pt;
        }
        .desc1  { top: 304pt; font-size: 11.5pt; line-height: 14pt; padding: 0; }
        .period { top: 330pt; font-size: 11.5pt; line-height: 14pt; }
        .issued { top: 417pt; font-size: 11.5pt; line-height: 14pt; }
        .signer-position { top: 417pt; font-size: 11.5pt; font-weight: bold; line-height: 14pt; }

        .signature { position: absolute; top: 456pt; left: 361pt; width: 120pt; height: 50pt; }
        .signature img { width: 120pt; height: 50pt; }

        .signer-name { top: 525pt; font-size: 12pt; font-weight: bold; line-height: 16pt; }
        .signer-nip  { top: 541pt; font-size: 12pt; font-weight: bold; line-height: 16pt; }
    </style>
</head>
<body>
    <img class="bg" src="{{ $background }}" alt="">

    {{-- Nama peserta (di atas garis) --}}
    <div class="t name">{{ $name }}</div>

    {{-- "Telah melaksanakan Magang Mandiri Pada Bidang ..."
         Baris "Dinas Kesehatan Jawa Timur" sudah ada di template. --}}
    <div class="t desc1">Telah melaksanakan Magang Mandiri Pada Bidang {{ $division }}</div>
    <div class="t period">Terhitung mulai dari {{ $period }}</div>

    <div class="t issued">Surabaya, {{ $issuedAt }}</div>
    <div class="t signer-position">{{ $signerPosition }}</div>

    @if($signature)
        <div class="signature"><img src="{{ $signature }}" alt=""></div>
    @endif

    <div class="t signer-name">{{ $signerName }}</div>
    <div class="t signer-nip">NIP. {{ $signerNip }}</div>
</body>
</html>