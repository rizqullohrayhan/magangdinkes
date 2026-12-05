<!doctype html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;text-align:center;padding:55px;border:8px double #1b5e83;color:#18384a}h1{font-size:34px;margin:12px}h2{font-size:27px;margin:22px}.muted{color:#526773}.number{font-size:17px;margin-top:30px}.qr{position:absolute;right:50px;bottom:35px;width:130px}</style></head><body>
@foreach ($logos as $logo)
    <img src="{{ $logo }}" alt="" style="height:55px; margin:0 8px">
@endforeach
<p>Dinas Kesehatan Provinsi Jawa Timur</p><h1>SERTIFIKAT MAGANG</h1><p>diberikan kepada</p><h2>{{ $certificate->printed_name }}</h2>
<p>Telah menyelesaikan kegiatan magang pada {{ $certificate->placement->subdivision->division->name }} — {{ $certificate->placement->subdivision->name }}</p>
<p>Periode {{ $certificate->placement->start_date->translatedFormat('j F Y') }} sampai {{ $certificate->placement->end_date->translatedFormat('j F Y') }}</p>
<p class="number">Nomor: {{ $certificate->status === \App\Enums\CertificateStatus::Draft ? '........' : $certificate->number }}</p><img class="qr" src="{{ $qr }}" alt="QR verifikasi sertifikat">@if ($certificate->status === \App\Enums\CertificateStatus::Draft)<p class="muted">DRAFT</p>@endif</body></html>
