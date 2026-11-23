@props(['label', 'type' => null])
@php
    // Warna konsisten: ok=hijau, wait=kuning, no=merah, sub=biru, gray=abu
    $map = ['ok' => ['disetujui', 'hadir', 'aktif', 'terbit', 'sah', 'diterima', 'berjalan', 'lengkap', 'dalam radius'],
            'wait' => ['menunggu', 'terlambat', 'perlu', 'di luar radius'],
            'no' => ['ditolak', 'alpa', 'dicabut', 'penuh', 'kuota penuh'],
            'sub' => ['diajukan', 'review', 'izin', 'sakit'],
            'gray' => ['draft', 'terkunci', 'selesai', 'todo', 'segera hadir']];
    $colors = ['ok' => 'success', 'wait' => 'warning', 'no' => 'danger', 'sub' => 'primary', 'gray' => 'secondary'];
    $t = $type;
    if (! $t) { 
        $l = mb_strtolower($label); 
        foreach ($map as $k => $words) { 
            foreach ($words as $w) { 
                if (str_starts_with($l, $w)) { 
                    $t = $k; break 2; 
                } 
            } 
        } 
    }
@endphp
<span {{ $attributes->class(['badge', 'text-bg-' . ($colors[$t ?? 'gray'] ?? 'secondary')]) }}>{{ $label }}</span>
