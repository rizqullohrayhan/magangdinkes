<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 1in; }
    body { margin: 0; font: 10pt/1.25 "DejaVu Sans", sans-serif; }
    h1, h2 { font-size: 11pt; margin: 0 0 10pt; }
    h1, th, .number { text-align: center; }
    h2 { margin-top: 12pt; page-break-after: avoid; }
    table { width: 100%; table-layout: fixed; border-collapse: collapse; }
    td, th { vertical-align: top; word-wrap: break-word; padding: 2pt 0; }
    .scores td, .scores th { border: 0.7pt solid black; padding: 3pt; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
</style>
</head>
<body>
<h1>FORMULIR/LEMBAR PENILAIAN KINERJA MAGANG MAHASISWA<br>
DI DINAS KESEHATAN PROVINSI JAWA TIMUR TAHUN {{ $placement->start_date->year }}<br>
SEKSI/SUBBAGIAN/TIM KERJA {{ $placement->subdivision?->name ?? '-' }}</h1>
<p>Semester :……………… Tahun Akademik 20…../20…..</p>
<table>
@foreach($identity as $label => $value)
    <tr>
        <td style="width:42.42%">{{ $label }}</td>
        <td style="width:2.97%">:</td>
        <td>{!! nl2br(e(filled($value) ? $value : '-')) !!}</td>
    </tr>
@endforeach
</table>
<h2>Penilaian Kinerja Magang</h2>
<table class="scores">
    <thead>
    <tr>
        <th style="width:7.47%">No</th>
        <th style="width:15.56%">Kriteria Penilaian</th>
        <th style="width:21.46%">Kurang<br>(Range Nilai &lt; 55)</th>
        <th style="width:22.33%">Cukup<br>(Range Nilai 55-79)</th>
        <th style="width:21.40%">Baik<br>(Range Nilai &gt;= 80)</th>
        <th style="width:11.78%">Score<br>0-100</th>
    </tr>
    </thead>
    <tbody>
    @foreach($details as $detail)
        <tr>
            <td class="number">{{ $loop->iteration }}</td>
            <td>{{ $detail->gradeComponent->name }}</td>
            @foreach(['desc_kurang', 'desc_cukup', 'desc_baik'] as $field)
                <td>{!! nl2br(e($detail->gradeComponent->{$field} ?? '-')) !!}</td>
            @endforeach
            <td class="number">{{ $detail->score ?? '-' }}</td>
        </tr>
    @endforeach
    <tr>
        <th colspan="5">Jumlah</th>
        <th>{{ $evaluation->final_score ?? '-' }}</th>
    </tr>
    </tbody>
</table>
</body>
</html>
