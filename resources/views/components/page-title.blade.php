{{--
    Renders title as the heading and optional sub as explanatory text. No slots.
--}}@props(['title', 'sub' => null])
<h2 class="h4 mb-3">{{ $title }}</h2>@if ($sub)<p class="text-secondary mt-n2">{{ $sub }}</p>@endif
