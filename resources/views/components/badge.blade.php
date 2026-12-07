{{--
    Renders a status badge. Props: label and type override the text and Bootstrap variant; status
    accepts a backed enum and supplies label() and color() when available. Extra attributes merge
    into the badge element. No slots.
--}}@props(['label' => null, 'type' => null, 'status' => null])
@php
    if ($status instanceof \BackedEnum) {
        $label ??= method_exists($status, 'label') ? $status->label() : $status->value;
        $type ??= method_exists($status, 'color') ? $status->color() : 'secondary';
    }
    $label ??= '';
    // Warna badge status mengikuti color() enum.
    $map = ['ok' => ['disetujui', 'hadir', 'aktif', 'terbit', 'sah', 'diterima', 'berjalan', 'lengkap', 'dalam radius'],
            'wait' => ['menunggu', 'terlambat', 'perlu', 'di luar radius'],
            'no' => ['ditolak', 'alpa', 'dicabut', 'penuh', 'kuota penuh'],
            'sub' => ['diajukan', 'review', 'izin', 'sakit'],
            'gray' => ['draft', 'terkunci', 'selesai', 'todo', 'segera hadir']];
    $colors = ['ok' => 'success', 'wait' => 'warning', 'no' => 'danger', 'sub' => 'primary', 'gray' => 'secondary', 'primary' => 'primary', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'secondary' => 'secondary'];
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
