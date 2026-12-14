<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat Magang - {{ $name }}</title>
    <link rel="preconnect" href="https://googleapis.com">
    <link rel="preconnect" href="https://gstatic.com" crossorigin>
    <link href="https://googleapis.com" rel="stylesheet">

    <style>
        @page { margin: 0; size: 842pt 595pt; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { width: 842pt; height: 595pt; }
        body { font-family: 'Poppins', sans-serif; color: #111; }
        /* body { font-family: 'Codec Pro', Georgia, serif; color: #111; } */

        /* Template kosong sebagai background penuh (A4 landscape = 842 x 595 pt) */
        .bg { position: absolute; top: 0; left: 0; width: 842pt; height: 595pt; }

        /* Semua teks dinamis: lebar penuh halaman, rata tengah */
        .t { position: absolute; left: 0; width: 842pt; text-align: center; }

        .number { top: 200pt; font-size: 16pt; line-height: 14pt; font-weight: 900; }

        .name {
            top: {{ $nameTop ?? 250 }}pt;
            font-family: 'Times-Roman', 'DejaVu Serif', serif;
            font-weight: bold;
            color: #C99A3E;           /* emas (dompdf tidak mendukung gradient pada teks) */
            line-height: 40pt;
            /* font menyusut otomatis untuk nama panjang */
            font-size: {{ mb_strlen($name) > 32 ? 26 : (mb_strlen($name) > 26 ? 30 : 34) }}pt;
        }
        .desc1  { top: 300pt; font-size: 11.5pt; line-height: 14pt; }
        .institution { top: 315pt; font-size: 11.5pt; line-height: 14pt; }
        .period { top: 330pt; font-size: 11.5pt; line-height: 14pt; }
        .issued { top: 417pt; font-size: 11.5pt; line-height: 14pt; }
        .signer-position { top: 432pt; font-size: 11.5pt; font-weight: bold; line-height: 14pt; }

        .signature { position: absolute; top: 456pt; left: 361pt; width: 120pt; height: 50pt; }
        .signature img { width: 120pt; height: 50pt; }

        .signer-name { top: 525pt; font-size: 12pt; font-weight: bold; line-height: 16pt; }
        .signer-nip  { top: 541pt; font-size: 12pt; font-weight: bold; line-height: 16pt; }
    </style>
</head>
<body>
    <img class="bg" src="{{ $background }}" alt="">

    <div class="t number">No : <u>400.14.5/&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/102.5/{{ $year }}</u></div>
    {{-- Nama peserta (di atas garis) --}}
    <div class="t name">{{ $name }}</div>

    {{-- "Telah melaksanakan Magang Mandiri Pada Bidang ..."
         Baris "Dinas Kesehatan Jawa Timur" sudah ada di template. --}}
    <div class="t desc1">Telah melaksanakan Magang Mandiri Pada Bidang {{ $division }} Tim Kerja {{ $subdivision }}</div>
    <div class="t institution">Dinas Kesehatan Provinsi Jawa Timur</div>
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