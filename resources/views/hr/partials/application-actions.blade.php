<button class="btn btn-outline-primary btn-sm" type="button"
    data-application-summary="{{ route('hr.applications.show', ['application' => $application, 'ringkas' => 1]) }}">Detail kelompok</button>
@if ($application->status === \App\Enums\ApplicationStatus::SUBMITTED)
    <a class="btn btn-primary btn-sm" href="{{ route('hr.applications.show', $application) }}">Terima &amp; Tempatkan</a>
    <button class="btn btn-outline-danger btn-sm mt-2" type="button" data-decision="reject" data-action="{{ route('hr.applications.reject', $application) }}" data-method="POST" data-subject="{{ $application->full_name }}" data-reason-field="reason">Tolak</button>
@else
    <span class="text-secondary">Diproses {{ $application->verified_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
@endif
