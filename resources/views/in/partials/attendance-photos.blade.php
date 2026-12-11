{{-- {{ $a }} --}}
@if ($a->check_in_photo)<a href="{{ route('in.attendance.photo', [$a, 'in']) }}" target="_blank">Masuk</a>@endif
@if ($a->check_out_photo) / <a href="{{ route('in.attendance.photo', [$a, 'out']) }}" target="_blank">Pulang</a>@endif