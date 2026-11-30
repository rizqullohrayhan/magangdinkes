@if ($application->status === \App\Enums\ApplicationStatus::SUBMITTED)
    <button class="btn btn-primary btn-sm" type="button" data-application-action="accept"
        data-application-id="{{ $application->id }}" data-default-subdivision="{{ $application->preferred_subdivision_id }}"
        data-start="{{ $application->requested_start_date->toDateString() }}" data-end="{{ $application->requested_end_date->toDateString() }}">Terima &amp; tempatkan</button>
    <details class="mt-2"><summary class="text-danger">Tolak</summary>
        <form class="mt-2" method="POST" action="{{ route('hr.applications.reject', $application) }}">@csrf
            <label class="form-label" for="reason-{{ $application->id }}">Alasan penolakan</label>
            <textarea class="form-control" id="reason-{{ $application->id }}" name="reason" minlength="5" maxlength="2000" required></textarea>
            <button class="btn btn-danger btn-sm mt-2">Simpan penolakan</button>
        </form>
    </details>
@else
    <span class="text-secondary">Diproses {{ $application->verified_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
@endif
