@if ($application->status === \App\Enums\ApplicationStatus::SUBMITTED)
    <button class="btn btn-primary btn-sm" type="button" data-application-action="accept"
        data-application-id="{{ $application->id }}" data-default-subdivision="{{ $application->preferred_subdivision_id }}"
        data-start="{{ $application->requested_start_date->toDateString() }}" data-end="{{ $application->requested_end_date->toDateString() }}">Terima &amp; tempatkan</button>
    <button class="btn btn-outline-danger btn-sm mt-2" type="button" data-decision="reject" data-action="{{ route('hr.applications.reject', $application) }}" data-method="POST" data-subject="{{ $application->full_name }}" data-reason-field="reason">Tolak</button>
@else
    <span class="text-secondary">Diproses {{ $application->verified_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
@endif
