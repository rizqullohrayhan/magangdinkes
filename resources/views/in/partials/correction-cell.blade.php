<form method="POST" action="{{ route('in.corrections.store', $attendance) }}" class="d-flex gap-2 flex-wrap">@csrf<input
        class="form-control" type="datetime-local" name="proposed_check_in_at" aria-label="Waktu masuk usulan"><input
        class="form-control" type="datetime-local" name="proposed_check_out_at" aria-label="Waktu pulang usulan"><input
        class="form-control" name="reason" placeholder="Alasan koreksi" aria-label="Alasan koreksi" required><button
        class="btn btn-primary btn-sm">Ajukan</button></form>
@foreach ($attendance->corrections as $correction)
    <div class="small mt-1">{{ $correction->reason }} · <x-badge :status="$correction->status" /> @if($correction->note)
{{ $correction->note }} @endif</div>@endforeach