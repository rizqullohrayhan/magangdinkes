<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Jobs\GenerateAcceptanceLetter;
use App\Models\Application;
use App\Models\ApplicationMember;
use App\Models\AttendanceLocation;
use App\Models\Institution;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\ApplicationAcceptedNotification;
use App\Notifications\ApplicationGroupSummaryNotification;
use App\Notifications\ApplicationRejectedNotification;
use App\Notifications\ApplicationSubmittedNotification;
use App\Notifications\QueuedResetPasswordNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates public application intake and SDMK verification, using SubdivisionQuotaService and
 * AuditLogger to turn accepted application_members into placements.
 */
class ApplicationWorkflowService
{
    /**
     * Bind quota reservations, identity review and auditing for SDMK decisions.
     *
     * @param ApplicantIdentityService $identities Batch account suggestions.
     *
     * @param  SubdivisionQuotaService  $quotas  Quota validation and placement reservation service.
     * @param  AuditLogger  $auditLogger  Audit writer for attributable domain operations.
     */
    public function __construct(
        private readonly SubdivisionQuotaService $quotas,
        private readonly AuditLogger $auditLogger,
        private readonly ApplicantIdentityService $identities,
    ) {}

    /**
     * Store the cover letter privately and create a submitted application in a transaction. Normalize
     * member emails and check locked pending matches, resolve the institution and active subdivision,
     * audit each member and update the initial consent history. Delete the upload on transaction failure
     * and notify the leader after the transaction returns.
     *
     * @param  array<string, mixed>  $data  Validated application fields including member rows, institution choice, subdivision and requested dates.
     * @param  UploadedFile  $coverLetter  Validated cover letter uploaded with the application.
     *
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function submit(array $data, UploadedFile $coverLetter): Application
    {
        $path = $coverLetter->store('application-letters', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['cover_letter' => 'Surat pengantar gagal disimpan. Silakan unggah kembali.']);
        }

        try {
            $application = DB::transaction(/** Persist the application and its group members together. */ function () use ($data, $path): Application {
                $members = collect($data['members'])->map(/** Normalize applicant email addresses before checking for pending applications. */ function (array $member): array {
                    $member['email'] = Str::lower($member['email']);

                    return $member;
                });
                $pendingEmails = ApplicationMember::query()
                    ->where('status', ApplicationStatus::SUBMITTED)
                    ->whereIn(DB::raw('LOWER(email)'), $members->pluck('email'))
                    ->orderBy('email')
                    ->lockForUpdate()
                    ->pluck('email')
                    ->map(/** Normalize the returned pending email before comparing it. */ fn (string $email) => Str::lower($email));
                $occupiedEmails = User::query()->where('role', UserRole::INTERN)
                    ->whereIn(DB::raw('LOWER(email)'), $members->pluck('email'))
                    ->whereHas('intern.placements', fn (Builder $query) => $query->active())
                    ->pluck('email')->map(fn (string $email) => Str::lower($email));
                $errors = [];
                foreach ($members as $index => $member) {
                    if ($pendingEmails->contains($member['email'])) {
                        $errors["members.{$index}.email"] = 'Email masih memiliki pengajuan yang menunggu verifikasi.';
                    } elseif ($occupiedEmails->contains($member['email'])) {
                        $errors["members.{$index}.email"] = 'Peserta masih memiliki penempatan aktif atau terjadwal.';
                    }
                }
                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                $institution = ! empty($data['institution_id'])
                    ? Institution::query()->findOrFail($data['institution_id'])
                    : null;
                $subdivision = Subdivision::query()->active()
                    ->whereHas('division', /** Require the preferred subdivision's division to be active. */ fn ($query) => $query->active())
                    ->find($data['preferred_subdivision_id']);

                if ($subdivision === null) {
                    throw ValidationException::withMessages([
                        'preferred_subdivision_id' => 'Sub-bidang yang dipilih sedang tidak aktif.',
                    ]);
                }

                $application = Application::query()->create([
                    ...$members->first(),
                    ...Arr::only($data, ['cover_letter_number', 'cover_letter_date', 'cover_letter_signer_position', 'cover_letter_place']),
                    'institution_id' => $institution?->id,
                    'institution_name' => $institution?->name ?? $data['institution_name'],
                    'preferred_subdivision_id' => $data['preferred_subdivision_id'],
                    'requested_start_date' => $data['requested_start_date'],
                    'requested_end_date' => $data['requested_end_date'],
                    'cover_letter_path' => $path,
                    'status' => ApplicationStatus::SUBMITTED,
                ]);

                $application->members()->createMany($members->skip(1)->map(/** Default each non-leader member to submitted status. */ fn (array $member) => $member + ['status' => ApplicationStatus::SUBMITTED])->all());
                foreach ($application->members()->get() as $record) {
                    $this->auditLogger->log('application_member_submitted', 'application_members', $record->id,
                        null, ['application_id' => $application->id, 'status' => ApplicationStatus::SUBMITTED->value]);
                }

                $application->histories()->latest('id')->firstOrFail()->update([
                    'note' => 'Pengajuan dikirim dan persetujuan pemrosesan data pribadi diberikan.',
                ]);

                return $application;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        Notification::route('mail', $application->email)
            ->notify(new ApplicationSubmittedNotification($application->tracking_code, $application->full_name));

        return $application;
    }

    /**
     * Lock and reject a submitted application and every member in one transaction. Update verifier fields
     * and history, audit the decisions and dispatch the rejection notification inside the transaction.
     *
     * @param  Application  $application  Application targeted by the operation.
     * @param  string  $reason  Text explaining the decision, when required by the workflow.
     *
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function reject(Application $application, string $reason): Application
    {
        return DB::transaction(/** Lock the application before applying group rejection. */ function () use ($application, $reason): Application {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            $this->ensurePending($application);

            $application->update([
                'status' => ApplicationStatus::REJECTED,
                'rejection_reason' => $reason,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);
            $application->histories()->create([
                'status' => ApplicationStatus::REJECTED,
                'rejection_reason' => $reason,
                'note' => 'Pengajuan ditolak oleh SDMK.',
            ]);

            $this->auditLogger->log('application_rejected', 'applications', $application->id,
                ['status' => ApplicationStatus::SUBMITTED->value],
                ['status' => ApplicationStatus::REJECTED->value, 'reason' => $reason],
                auth()->id());

            foreach ($application->members()->get() as $member) {
                $this->decideMember($member, ApplicationStatus::REJECTED, $reason);
            }

            Notification::route('mail', $application->email)
                ->notify(new ApplicationRejectedNotification($application->tracking_code, $reason));

            return $application->fresh(['histories']);
        });
    }

    /**
     * Decide all application_members atomically under application, member and quota locks. Check that
     * decisions cover every member, recheck identity signals and reserve quota before creating
     * placements. Only new accounts receive password setup. Returning participants retain their
     * credentials and receive placement notices. Retry the transaction up to three times.
     *
     * @param  Application  $application  Application targeted by the operation.
     * @param  array  $data  Decisions keyed by application_member ID, or one shared accepted placement payload for all members.
     * @param  bool  $bulk  Skip the whole submission when any member requires identity review.
     * @return void
     *
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws ModelNotFoundException If a required record can no longer be resolved in scope.
     *
     * @see SubdivisionQuotaService::reserve()
     */
    public function accept(Application $application, array $data, bool $bulk = false): void
    {
        DB::transaction(/** Lock the application and reserve all accepted members' capacity before writing placements. */ function () use ($application, $data, $bulk): void {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            $this->ensurePending($application);
            // Lock the application and its ordered members before reserving capacity.
            $members = $application->members()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $groupForm = array_key_exists('members', $data);
            $decisions = $groupForm ? $data['members'] : $members->map(/** Use the shared placement data as acceptance for every member in the flat flow. */ fn () => $data + ['accepted' => true])->all();

            if (array_diff_key($members->all(), $decisions) || array_diff_key($decisions, $members->all())) {
                throw ValidationException::withMessages(['members' => 'Keputusan harus diisi untuk setiap anggota pengajuan.']);
            }

            ksort($decisions, SORT_NUMERIC);
            $accepted = array_filter($decisions, /** Keep only member decisions marked accepted. */ fn (array $row) => (bool) $row['accepted']);
            $matches = $this->identities->suggestions($application, $members->only(array_keys($accepted)), true);
            if ($bulk && $matches->contains(fn ($candidates) => $candidates->isNotEmpty())) {
                throw ValidationException::withMessages(['members' => 'Ada kecocokan akun. Konfirmasi identitas setiap anggota di detail pengajuan.']);
            }
            $accounts = collect($matches)->collapse()->unique('id');
            $internIds = $accounts->pluck('intern.id')->filter()->sort()->values();
            $lockedInterns = Intern::query()->whereKey($internIds->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lockedQuotas = $this->quotas->lockForSubdivisions(array_column($accepted, 'subdivision_id'));
            $planned = [];
            $errors = [];
            $returningInterns = [];
            $resources = $this->placementResources($accepted);
            $usedPlacementMembers = Placement::withTrashed()->whereIn('application_member_id', array_keys($accepted))
                ->pluck('application_member_id')->all();

            foreach ($accepted as $id => $row) {
                try {
                    $this->validatePlacementResources($row, $resources);
                    if (in_array($id, $usedPlacementMembers, true)) {
                        throw ValidationException::withMessages(['placement' => 'Anggota ini sudah memiliki penempatan, termasuk penempatan yang diarsipkan.']);
                    }
                    $candidates = $matches->get($id);
                    $choice = $row['confirmed_user_id'] ?? null;
                    if ($candidates->isNotEmpty() && ! $choice) {
                        throw ValidationException::withMessages(['confirmed_user_id' => 'Konfirmasi identitas peserta melalui detail pengajuan sebelum menerima dan menempatkan.']);
                    }
                    if ($choice === 'new') {
                        if ($candidates->contains(fn ($candidate) => $candidate->trashed())) {
                            throw ValidationException::withMessages(['email' => 'Akun diarsipkan. Gunakan aksi Pulihkan akun terlebih dahulu.']);
                        }
                        if ($candidates->contains(fn ($candidate) => Str::lower($candidate->email) === Str::lower($members[$id]->email))) {
                            throw ValidationException::withMessages(['email' => 'Email pemohon sudah dipakai akun lain.']);
                        }
                    } elseif ($account = $candidates->get((int) $choice)) {
                        $intern = $this->confirmedIntern($account, $row, $lockedInterns->get($account->intern?->id));
                        if (collect($returningInterns)->contains('id', $intern->id)) {
                            throw ValidationException::withMessages(['confirmed_user_id' => 'Akun yang sama tidak dapat menerima dua penempatan dalam satu pengajuan.']);
                        }
                        $this->assertAvailableIntern($intern, $row);
                        $returningInterns[$id] = $intern;
                    } elseif ($choice || ! empty($row['update_profile'])) {
                        throw ValidationException::withMessages(['confirmed_user_id' => 'Akun berubah. Muat ulang halaman dan periksa identitas peserta.']);
                    }
                    $this->quotas->reserve($row, $lockedQuotas, $planned);
                } catch (ValidationException $exception) {
                    foreach ($exception->errors() as $field => $messages) {
                        $errors[$groupForm ? "members.{$id}.{$field}" : $field] = $messages;
                    }
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $consentAt = $application->histories()->oldest('created_at')->value('created_at') ?? now();
            $summary = [];
            $leaderInternId = null;
            foreach ($members as $id => $member) {
                if (! isset($accepted[$id])) {
                    $this->decideMember($member, ApplicationStatus::REJECTED, $decisions[$id]['rejection_reason']);
                    $summary[] = ['name' => $member->full_name, 'placement' => null];

                    continue;
                }

                $row = $accepted[$id];
                $intern = $returningInterns[$id] ?? null;
                $newAccount = $intern === null;
                $profile = $member->only(['major', 'education_level', 'phone'])
                    + $application->only(['institution_id', 'institution_name', 'address'])
                    + ['student_number' => $member->student_number ?? ''];

                if ($newAccount) {
                    try {
                        $user = User::query()->create([
                            'name' => $member->full_name,
                            'email' => $member->email,
                            'password' => Str::random(20),
                            'role' => UserRole::INTERN,
                            'is_active' => true,
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        $field = $groupForm ? "members.{$id}.email" : 'email';
                        throw ValidationException::withMessages([$field => 'Email ini baru saja digunakan. Muat ulang halaman dan periksa identitas peserta.']);
                    }

                    $intern = $user->intern()->create($profile + ['consented_at' => $consentAt]);
                } elseif (! empty($row['update_profile'])) {
                    $intern->update(Arr::only($profile, ['institution_id', 'institution_name', 'major', 'education_level']));
                }

                try {
                    $placement = $application->placements()->create([
                        ...Arr::only($accepted[$id], ['subdivision_id', 'supervisor_id', 'attendance_location_id', 'start_date', 'end_date']),
                        'application_member_id' => $member->id,
                        'intern_id' => $intern->id,
                        'status' => PlacementStatus::ACTIVE,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $field = $groupForm ? "members.{$id}.placement" : 'placement';
                    throw ValidationException::withMessages([$field => 'Anggota ini sudah memiliki penempatan, termasuk penempatan yang diarsipkan.']);
                }
                $this->decideMember($member, ApplicationStatus::ACCEPTED, null, $placement);
                if ($member->is_leader) {
                    $leaderInternId = $intern->id;
                }

                $summary[] = [
                    'name' => $member->full_name,
                    'placement' => $resources['subdivisions'][$placement->subdivision_id]->name.' | '.$resources['supervisors'][$placement->supervisor_id]->user->name.' | '
                        .$resources['locations'][$placement->attendance_location_id]->name.' | '.$placement->start_date->format('d/m/Y').' sampai '.$placement->end_date->format('d/m/Y'),
                ];
                if ($newAccount) {
                    $user->notify((new QueuedResetPasswordNotification(Password::createToken($user)))->afterCommit());
                    $user->notify(new ApplicationAcceptedNotification($application->tracking_code, $member->full_name, $placement->subdivision));
                } else {
                    DB::afterCommit(fn () => $intern->user->notify(new \App\Notifications\PlacementLifecycleNotification($placement, false)));
                }
            }

            $status = $accepted === [] ? ApplicationStatus::REJECTED : ApplicationStatus::ACCEPTED;
            $reason = $accepted === [] ? 'Seluruh anggota ditolak.' : null;
            $application->update([
                'intern_id' => $leaderInternId,
                'status' => $status,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $application->histories()->create([
                'status' => $status,
                'rejection_reason' => $reason,
                'note' => 'Verifikasi anggota selesai.',
            ]);
            $this->auditLogger->log($status === ApplicationStatus::ACCEPTED ? 'application_accepted' : 'application_rejected', 'applications', $application->id,
                ['status' => ApplicationStatus::SUBMITTED->value],
                ['status' => $status->value, 'accepted_count' => count($accepted), 'rejected_count' => count($members) - count($accepted)],
                auth()->id());

            if (! $application->members->contains(fn ($member) => $member->is_leader && isset($returningInterns[$member->id]))) {
                ($leaderInternId ? $application->intern()->firstOrFail()->user : Notification::route('mail', $application->email))
                    ->notify(new ApplicationGroupSummaryNotification($application->tracking_code, $summary));
            }
            if ($status === ApplicationStatus::ACCEPTED) {
                GenerateAcceptanceLetter::dispatch($application->id, auth()->id())->afterCommit();
            }
        }, 3);
    }

    /**
     * Require SDMK to confirm the specific displayed account; archived records must be restored separately.
     *
     * @throws ValidationException If the account cannot be reused or has not been confirmed.
     */
    private function confirmedIntern(User $user, array $row, ?Intern $lockedIntern): Intern
    {
        if ($user->trashed()) {
            throw ValidationException::withMessages(['email' => 'Email ini dipakai akun yang diarsipkan. Gunakan aksi Pulihkan akun terlebih dahulu.']);
        }
        if ($user->role !== UserRole::INTERN || ! $lockedIntern || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Email ini tidak terhubung ke akun peserta aktif dengan profil yang tersedia.']);
        }
        if ((int) ($row['confirmed_user_id'] ?? 0) !== $user->id) {
            throw ValidationException::withMessages(['confirmed_user_id' => 'Konfirmasi identitas akun peserta lama di halaman detail pengajuan.']);
        }

        return $lockedIntern;
    }

    /**
     * Reject overlapping periods and an existing current or future active placement on reapplication.
     *
     * @throws ValidationException If the requested period conflicts with the participant's placement.
     */
    private function assertAvailableIntern(Intern $intern, array $period, ?int $exclude = null): void
    {
        $conflicts = $intern->placements()->countable()
            ->when($exclude, fn (Builder $query) => $query->whereKeyNot($exclude))
            ->where(function (Builder $query) use ($period, $exclude): void {
                $query->where(fn (Builder $overlap) => $overlap
                    ->whereDate('start_date', '<=', $period['end_date'])->whereDate('end_date', '>=', $period['start_date']));
                if ($exclude === null) {
                    $query->orWhere(fn (Builder $active) => $active->active());
                }
            })->lockForUpdate()->first();

        if ($conflicts) {
            throw ValidationException::withMessages(['start_date' => 'Peserta masih memiliki penempatan aktif, terjadwal, atau periode penempatan yang beririsan.']);
        }
    }

    /**
     * Persist a member decision and optional resulting intern, then audit the status, reason and
     * placement references.
     *
     * @param  ApplicationMember  $member  Application member to render or update.
     * @param  ApplicationStatus  $status  Target enum state to persist.
     * @param  string|null  $reason  Text explaining the decision, when required by the workflow.
     * @param  Placement|null  $placement  Placement that owns the records affected by the operation.
     */
    private function decideMember(ApplicationMember $member, ApplicationStatus $status, ?string $reason, ?Placement $placement = null): void
    {
        $member->update([
            'status' => $status,
            'rejection_reason' => $reason,
            'intern_id' => $placement?->intern_id,
        ]);
        $this->auditLogger->log('application_member_verified', 'application_members', $member->id,
            ['status' => ApplicationStatus::SUBMITTED->value],
            [
                'application_id' => $member->application_id,
                'status' => $status->value,
                'subdivision_id' => $placement?->subdivision_id,
                'placement_id' => $placement?->id,
                'reason' => $reason,
            ], auth()->id());
    }

    /**
     * Reassign a placement under application, quota and placement locks. Exclude the current placement
     * from quota usage, mark the letter stale when its printed assignment fields change, and retry the
     * transaction up to three times.
     *
     * @param  Placement  $placement  Placement that owns the records affected by the operation.
     * @param  array  $data  Validated subdivision, supervisor, attendance location and placement date changes.
     *
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function updatePlacement(Placement $placement, array $data): Placement
    {
        return DB::transaction(/** Keep placement edits ordered behind the parent application lock. */ function () use ($placement, $data): Placement {
            $application = Application::query()->lockForUpdate()->findOrFail($placement->application_id);
            $internId = $placement->intern_id;
            $intern = Intern::query()->lockForUpdate()->findOrFail($internId);
            $this->assertAvailableIntern($intern, $data, $placement->id);
            $lockedQuotas = $this->quotas->lockForSubdivisions([$data['subdivision_id']]);
            $placement = Placement::query()->lockForUpdate()->findOrFail($placement->id);
            abort_if($placement->status === PlacementStatus::CANCELLED, 403);
            $this->validatePlacementResources($data, $this->placementResources([$data]));

            $planned = [];
            $this->quotas->reserve($data, $lockedQuotas, $planned, $placement->id);

            $placement->update($data);
            if ($placement->wasChanged(['subdivision_id', 'supervisor_id', 'start_date', 'end_date'])) {
                $this->flagLetterStale($application);
            }

            return $placement->fresh(['application', 'intern.user', 'subdivision.division', 'supervisor.user', 'attendanceLocation']);
        }, 3);
    }

    /**
     * Reject issued certificates, archive the draft and delete its file only after commit.
     * Preserve related work, attribute the cancellation and flag the acceptance letter stale.
     *
     * @param array $data Required reason and effective date.
     * @return Placement
     * @throws ValidationException When an issued certificate still exists.
     *
     * @param  Placement  $placement  Placement that owns the records affected by the operation.
     *
     * @throws ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function cancelPlacement(Placement $placement, array $data): Placement
    {
        return DB::transaction(/** Serialize cancellation behind the parent application lock. */ function () use ($placement, $data): Placement {
            $application = Application::query()->lockForUpdate()->findOrFail($placement->application_id);
            $placement = Placement::query()->lockForUpdate()->findOrFail($placement->id);
            if ($placement->status === PlacementStatus::CANCELLED) {
                return $placement;
            }
            if ($placement->certificate()->where('status', \App\Enums\CertificateStatus::ISSUED)->exists()) {
                throw ValidationException::withMessages(['cancellation_reason' => 'Cabut sertifikat yang masih berlaku sebelum membatalkan penempatan.']);
            }

            $draft = $placement->certificate()->where('status', \App\Enums\CertificateStatus::Draft)->lockForUpdate()->first();
            if ($draft) {
                $path = $draft->draft_path ?: $draft->file_path;
                $draft->delete();
                if ($path) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($path));
                }
            }
            $placement->update(Arr::only($data, ['cancellation_reason', 'cancellation_effective_date'])
                + ['status' => PlacementStatus::CANCELLED, 'cancelled_by' => auth()->id(), 'cancelled_at' => now()]);
            $this->flagLetterStale($application);
            $placement->load(['intern.user', 'supervisor.user', 'subdivision']);
            DB::afterCommit(function () use ($placement): void {
                Notification::send(collect([$placement->intern?->user, $placement->supervisor?->user])->filter(),
                    new \App\Notifications\PlacementLifecycleNotification($placement, true));
            });

            return $placement;
        });
    }

    /**
     * Set is_draft_stale on an existing letter and audit the transition only when the flag changes.
     *
     * @param  Application  $application  Application targeted by the operation.
     */
    private function flagLetterStale(Application $application): void
    {
        $letter = $application->acceptanceLetter()->first();
        if ($letter && ! $letter->is_draft_stale) {
            $letter->update(['is_draft_stale' => true]);
            $this->auditLogger->log('acceptance_letter_stale', 'acceptance_letters', $letter->id,
                ['is_draft_stale' => false], ['is_draft_stale' => true]);
        }
    }

    /**
     * Batch-load active divisions and subdivisions, supervisors with active users, and active attendance
     * locations indexed by ID.
     *
     * @param  array  $rows  Candidate placement rows carrying subdivision, supervisor and attendance location IDs.
     */
    private function placementResources(array $rows): array
    {
        return [
            'subdivisions' => Subdivision::query()->active()->whereHas('division', /** Limit placement subdivisions to active parent divisions. */ fn ($query) => $query->active())
                ->whereKey(array_column($rows, 'subdivision_id'))->get()->keyBy('id'),
            'supervisors' => Supervisor::query()->whereHas('user', /** Require the proposed supervisor's user account to be active. */ fn ($query) => $query->active())
                ->whereKey(array_column($rows, 'supervisor_id'))->with('user')->get()->keyBy('id'),
            'locations' => AttendanceLocation::query()->active()
                ->whereKey(array_column($rows, 'attendance_location_id'))->get()->keyBy('id'),
        ];
    }

    /**
     * Require the supervisor to belong to the active subdivision and the active attendance location to be
     * global or in that subdivision.
     *
     * @param  array  $data  Candidate subdivision_id, supervisor_id and attendance_location_id to reconcile.
     * @param  array  $resources  Validated placement resource lookups indexed by database ID.
     *
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function validatePlacementResources(array $data, array $resources): void
    {
        $subdivision = $resources['subdivisions']->get($data['subdivision_id']);
        $supervisor = $resources['supervisors']->get($data['supervisor_id']);
        $location = $resources['locations']->get($data['attendance_location_id']);

        if ($subdivision === null || $supervisor === null || $supervisor->subdivision_id !== $subdivision->id) {
            throw ValidationException::withMessages(['supervisor_id' => __('terms.supervisor').' harus aktif dan bertugas di sub-bidang penempatan.']);
        }

        if ($location === null || ($location->subdivision_id !== null && $location->subdivision_id !== $subdivision->id)) {
            throw ValidationException::withMessages(['attendance_location_id' => 'Lokasi presensi harus aktif dan sesuai dengan sub-bidang penempatan.']);
        }
    }

    /**
     * Reject decisions against an application outside submitted status.
     *
     * @param  Application  $application  Application targeted by the operation.
     *
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function ensurePending(Application $application): void
    {
        if ($application->status !== ApplicationStatus::SUBMITTED) {
            throw ValidationException::withMessages(['application' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }
    }
}
