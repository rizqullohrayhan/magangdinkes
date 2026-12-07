{{--
    Renders icon, value and label, with optional sub text. The tone prop selects a Bootstrap
    color, defaulting to blue. No slots.
--}}@props(['icon', 'value', 'label', 'sub' => null, 'tone' => 'blue'])
@php
    $colors = ['blue' => 'primary', 'green' => 'success', 'purple' => 'info', 'orange' => 'warning'];
    $color = $colors[$tone] ?? 'secondary';
    $textColor = $color === 'warning' ? 'warning-emphasis' : $color;
@endphp
<div class="card stat h-100">
    <div class="ic bg-{{ $color }}-subtle text-{{ $textColor }}">{{ $icon }}</div>
    <b>{{ $value }}</b><span>{{ $label }}</span>@if ($sub)<small>{{ $sub }}</small>@endif
</div>
