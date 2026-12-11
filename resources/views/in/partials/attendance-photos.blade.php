{{-- {{ $a }} --}}
@if ($a->check_in_photo)<a href="{{ route('in.attendance.photo', [$a, 'in']) }}">Masuk</a>@endif
@if ($a->check_out_photo) / <a href="{{ route('in.attendance.photo', [$a, 'out']) }}">Pulang</a>@endif