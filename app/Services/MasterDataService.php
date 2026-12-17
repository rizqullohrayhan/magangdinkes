<?php

namespace App\Services;

use App\Actions\CreateOrRestore;
use App\Enums\InstitutionType;
use App\Enums\UserRole;
use App\Models\AttendanceLocation;
use App\Models\Division;
use App\Models\GradeComponent;
use App\Models\Institution;
use App\Models\RenstraItem;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Implements SDMK master data screens and transactional mutations, consulting SubdivisionQuotaService
 * for capacity rules.
 */
class MasterDataService
{
    public const RESOURCES = ['divisions', 'subdivisions', 'quotas', 'institutions', 'supervisors', 'locations', 'grade-components', 'renstra'];

    public const ARCHIVABLE = [
        'divisions' => Division::class,
        'subdivisions' => Subdivision::class,
        'institutions' => Institution::class,
        'locations' => AttendanceLocation::class,
    ];

    public const SUPERVISOR_FIELDS = [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'employee_number' => ['nullable', 'string', 'max:30'],
        'position' => ['nullable', 'string', 'max:100'],
        'phone' => ['nullable', 'string', 'max:20'],
    ];

    /**
     * Bind the quota rules used by master data writes.
     *
     * @param SubdivisionQuotaService $quotas Quota validation and placement reservation service.
     */
    public function __construct(private readonly SubdivisionQuotaService $quotas) {}

    /**
     * Load master data and supporting form lists for the selected resource, with active grade weight
     * totals and the quota service.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @param bool $showArchived Include archived records alongside current records.
     * @param int $archiveRecord Focus the result on the linked archive record, if supplied.
     * @return array<string, mixed>
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function pageData(string $resource, bool $showArchived = false, int $archiveRecord = 0): array
    {
        $this->ensureResource($resource);

        $records = match ($resource) {
            'divisions' => Division::query()->withTrashed($showArchived)->withCount(['subdivisions', 'subdivisions as archived_master_children_count' => fn ($query) => $query->onlyTrashed()])->orderBy('name')->get(),
            'subdivisions' => Subdivision::query()->withTrashed($showArchived)->with(['division' => fn ($query) => $query->withTrashed()])->withCount(['quotas', 'placements', 'attendanceLocations as archived_master_children_count' => fn ($query) => $query->onlyTrashed()])->orderBy('name')->get(),
            'quotas' => SubdivisionQuota::query()->whereHas('subdivision.division')->with('subdivision.division')->orderBy('subdivision_id')->get(),
            'institutions' => Institution::query()->withTrashed($showArchived)->orderBy('name')->get(),
            'supervisors' => Supervisor::query()->whereHas('user')->with(['user', 'subdivision.division'])->orderBy('id')->get(),
            'locations' => AttendanceLocation::query()->withTrashed($showArchived)->with('subdivision.division')->orderBy('name')->get(),
            'grade-components' => GradeComponent::query()->ordered()->get(),
            'renstra' => RenstraItem::query()->orderBy('program_name')->orderBy('code')->get(),
        };

        return [
            'resource' => $resource,
            'showArchived' => $showArchived,
            'canShowArchive' => isset(self::ARCHIVABLE[$resource]),
            'title' => $this->title($resource),
            'records' => $showArchived && $archiveRecord > 0 && isset(self::ARCHIVABLE[$resource])
                ? $records->filter(fn (Model $record) => $record->getKey() === $archiveRecord && $record->trashed())
                : $records,
            'divisions' => Division::query()->active()->orderBy('name')->get(['id', 'name']),
            'subdivisions' => Subdivision::query()->active()->with('division')->orderBy('name')->get(),
            'institutionsTypes' => InstitutionType::cases(),
            'activeWeightTotal' => (float) GradeComponent::query()->active()->sum('weight'),
            'subdivisionQuotaService' => $this->quotas,
        ];
    }

    /**
     * Create the selected resource in a transaction, including quota, supervisor and grade-component
     * special handling.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @param array<string, mixed> $data Validated attributes for the selected resource.
     * @param bool $deferSetup Defer the supervisor setup link until the surrounding import commits.
     * @return Model
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function create(string $resource, array $data, bool $deferSetup = false): Model
    {
        $this->ensureResource($resource);

        return $this->createWithResult($resource, $data, $deferSetup)['model'];
    }

    /**
     * Create the resource and expose whether an archived master was recovered.
     *
     * @return array{model: Model, restored: bool}
     * @throws ValidationException If a key is already used.
     */
    public function createWithResult(string $resource, array $data, bool $deferSetup = false): array
    {
        $this->ensureResource($resource);
        if (isset(self::ARCHIVABLE[$resource])) {
            return app(CreateOrRestore::class)->handle(self::ARCHIVABLE[$resource], $data);
        }

        try {
            $model = DB::transaction(fn (): Model => match ($resource) {
                'quotas' => $this->saveQuota(null, $data),
                'supervisors' => $this->saveSupervisor(null, $data, $deferSetup),
                'grade-components' => $this->saveGradeComponent(null, $data),
                'renstra' => RenstraItem::query()->create($data),
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($resource !== 'supervisors') {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => $this->emailConflictMessage($data['email'])]);
        }

        return ['model' => $model, 'restored' => false];
    }

    /**
     * Find and update the selected resource in a transaction, applying the resource's capacity, account
     * or weight rules.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @param int $recordId Primary key of the requested master data or audit record, as applicable.
     * @param array<string, mixed> $data Validated attributes for the selected resource.
     * @return Model
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function update(string $resource, int $recordId, array $data): Model
    {
        $this->ensureResource($resource);

        return DB::transaction(/** Apply resource-specific updates in a transaction. */ function () use ($resource, $recordId, $data): Model {
            $record = $this->findRecord($resource, $recordId);

            return match ($resource) {
                'quotas' => $this->saveQuota($record, $data),
                'supervisors' => $this->saveSupervisor($record, $data),
                'grade-components' => $this->saveGradeComponent($record, $data),
                default => $this->updateRecord($record, $data),
            };
        });
    }

    /**
     * Delete or deactivate the selected master record in a transaction, blocking deletion of referenced
     * records and quotas with usage.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @param int $recordId Primary key of the requested master data or audit record, as applicable.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function delete(string $resource, int $recordId): void
    {
        $this->ensureResource($resource);

        DB::transaction(/** Apply referential checks and the appropriate deletion or deactivation in a transaction. */ function () use ($resource, $recordId): void {
            $record = $this->findRecord($resource, $recordId);

            match ($resource) {
                'divisions' => $this->deleteDivision($record),
                'subdivisions' => $this->deleteSubdivision($record),
                'quotas' => $this->deleteQuota($record),
                'institutions' => $this->deleteInstitution($record),
                'supervisors' => $this->deleteSupervisor($record),
                'locations' => $this->deleteLocation($record),
                'grade-components' => $record->update(['is_active' => false]),
                'renstra' => $record->update(['is_active' => false]),
            };
        });
    }

    /**
     * Lock the subdivision before creating or updating its capacity.
     * Reject capacity below current usage.
     *
     * @param Model|null $record Master data record to modify, or null for a create operation where supported.
     * @param array $data Subdivision ID and requested capacity.
     * @return SubdivisionQuota
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    private function saveQuota(?Model $record, array $data): SubdivisionQuota
    {
        if ($record !== null && $record->subdivision_id !== (int) $data['subdivision_id']) {
            throw ValidationException::withMessages(['subdivision_id' => 'Sub-bidang pada kuota yang sudah dibuat tidak dapat diubah.']);
        }

        $lockedQuotas = $this->quotas->lockForSubdivisions([$data['subdivision_id']]);
        $quota = $lockedQuotas->firstWhere('subdivision_id', (int) $data['subdivision_id']);
        if ($quota !== null && $quota->id !== $record?->id) {
            throw ValidationException::withMessages(['subdivision_id' => 'Sub-bidang ini sudah memiliki kuota.']);
        }

        if ($record === null) {
            $quota = SubdivisionQuota::query()->create($data);
        } else {
            $quota = SubdivisionQuota::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $quota->update($data);
        }

        $this->quotas->assertQuotaNotBelowUsage($quota);

        return $quota;
    }

    /**
     * Update the existing supervisor and account, or create both with an active supervisor role and send
     * a password setup notification.
     *
     * @param Model|null $record Master data record to modify, or null for a create operation where supported.
     * @param array $data Account name and email plus supervisor profile attributes.
     * @param bool $deferSetup Send the initial setup link only after the surrounding transaction commits.
     * @return Supervisor
     */
    private function saveSupervisor(?Model $record, array $data, bool $deferSetup = false): Supervisor
    {
        if ($record instanceof Supervisor) {
            try {
                if ($record->user->email !== $data['email']) {
                    throw ValidationException::withMessages(['email' => 'Gunakan menu Ubah email untuk mengganti email akun.']);
                }
                $record->user->update(['name' => $data['name']]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => $this->emailConflictMessage($data['email'])]);
            }
            $record->update(collect($data)->except(['name', 'email'])->all());

            return $record;
        }

        $user = User::query()->create([
            'name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64),
            'role' => UserRole::SUPERVISOR, 'is_active' => true,
        ]);
        $supervisor = Supervisor::query()->create([
            'user_id' => $user->id,
            'subdivision_id' => $data['subdivision_id'] ?? null,
            'employee_number' => $data['employee_number'] ?? null,
            'position' => $data['position'] ?? null,
            'phone' => $data['phone'] ?? null,
        ]);
        if ($deferSetup) {
            DB::afterCommit(
                /** Dispatch onboarding only after all imported accounts are stored. */ 
                // fn () => $user->sendPasswordResetNotification(Password::createToken($user))
                fn () => Notification::route('mail', $user->email)->notify(new \App\Notifications\SupervisorCreatedNotification($user->email, $user->name))
            );
        } else {
            Notification::route('mail', $user->email)->notify(new \App\Notifications\SupervisorCreatedNotification($user->email, $user->name));
        }

        return $supervisor;
    }

    /**
     * Calculate the prospective total active weight, excluding the old active value. Reject totals over
     * 100.0001 before writing the component.
     *
     * @param Model|null $record Master data record to modify, or null for a create operation where supported.
     * @param array $data Grade component attributes including weight and is_active.
     * @return GradeComponent
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function saveGradeComponent(?Model $record, array $data): GradeComponent
    {
        $current = (float) GradeComponent::query()->active()->sum('weight');
        if ($record instanceof GradeComponent && $record->is_active) {
            $current -= (float) $record->weight;
        }
        $next = $current + ((bool) $data['is_active'] ? (float) $data['weight'] : 0);

        if ($next > 100.0001) {
            throw ValidationException::withMessages(['weight' => 'Total bobot komponen aktif tidak boleh melebihi 100%.']);
        }

        if ($record instanceof GradeComponent) {
            $record->update($data);

            return $record;
        }

        return GradeComponent::query()->create($data);
    }

    /**
     * Persist the validated attribute changes on the selected model.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @param array $data Validated changes to the selected record.
     * @return Model
     */
    private function updateRecord(Model $record, array $data): Model
    {
        if (method_exists($record, 'uniqueKeys')) {
            $action = app(CreateOrRestore::class);
            $candidate = clone $record;
            $candidate->fill($data);
            $conflict = $action->matching($record, $candidate->getAttributes())
                ->whereKeyNot($record->getKey())->lockForUpdate()->first();
            if ($conflict) {
                throw $action->duplicate($record, $data);
            }

            try {
                $record->update($data);
            } catch (UniqueConstraintViolationException) {
                throw $action->duplicate($record, $data);
            }

            return $record;
        }

        $record->update($data);

        return $record;
    }

    /** @return string Localized feedback for an account email collision. */
    public function emailConflictMessage(string $email): string
    {
        return User::onlyTrashed()->where('email', $email)->exists()
            ? 'Email ini dipakai akun yang diarsipkan. Hubungi admin untuk memulihkannya.'
            : 'Email ini sudah dipakai.';
    }

    /**
     * Restore a single master after checking its natural keys and live parent.
     *
     * @throws ValidationException If a key is already used or the parent is unavailable.
     */
    public function restore(string $resource, int $id): Model
    {
        $class = self::ARCHIVABLE[$resource] ?? abort(404);
        $action = app(CreateOrRestore::class);

        try {
            return DB::transaction(function () use ($class, $id, $action): Model {
                $record = $class::onlyTrashed()->lockForUpdate()->findOrFail($id);
                if ($action->matching($record, $record->getAttributes())->withoutTrashed()->lockForUpdate()->first()) {
                    throw $action->duplicate($record, $record->getAttributes());
                }
                if ($record instanceof Subdivision && ! $record->division()->active()->exists()) {
                    throw ValidationException::withMessages(['division_id' => 'Pulihkan dan aktifkan bidang terlebih dahulu.']);
                }

                $record->restore();

                return $record;
            }, 2);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['record' => 'Kunci data ini sudah dipakai.']);
        }
    }

    /** @return int Number of archived children retained after recovery. */
    public function archivedChildren(Model $record): int
    {
        return match (true) {
            $record instanceof Division => $record->subdivisions()->onlyTrashed()->count(),
            $record instanceof Subdivision => $record->attendanceLocations()->onlyTrashed()->count() + $record->placements()->onlyTrashed()->count()
                + $record->projects()->onlyTrashed()->count() + $record->supervisors()->onlyTrashed()->count(),
            $record instanceof Institution => $record->interns()->onlyTrashed()->count(),
            $record instanceof AttendanceLocation => $record->placements()->onlyTrashed()->count(),
            default => 0,
        };
    }

    /**
     * Restore direct archived master children in one explicit operation.
     *
     * @throws ValidationException If a child cannot be recovered.
     */
    public function restoreChildren(string $resource, int $id): int
    {
        return DB::transaction(function () use ($resource, $id): int {
            [$children, $childResource] = match ($resource) {
                'divisions' => [Division::query()->active()->lockForUpdate()->findOrFail($id)->subdivisions(), 'subdivisions'],
                'subdivisions' => [Subdivision::query()->active()->lockForUpdate()->findOrFail($id)->attendanceLocations(), 'locations'],
                default => abort(404),
            };
            $ids = $children->onlyTrashed()->orderBy('id')->lockForUpdate()->pluck('id');
            foreach ($ids as $childId) {
                $this->restore($childResource, $childId);
            }

            return $ids->count();
        }, 2);
    }

    /**
     * Delete a division only when it has no subdivisions, including soft-deleted ones.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function deleteDivision(Model $record): void
    {
        if ($record->subdivisions()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => 'Bidang yang memiliki sub-bidang tidak dapat dihapus.']);
        }
        $record->delete();
    }

    /**
     * Delete a subdivision only when no placement including soft-deleted records or preferred application
     * references it.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function deleteSubdivision(Model $record): void
    {
        if ($record->placements()->withTrashed()->exists() || $record->preferredApplications()->exists()) {
            throw ValidationException::withMessages(['record' => 'Sub-bidang yang sudah dipakai pengajuan atau penempatan tidak dapat dihapus.']);
        }
        $record->delete();
    }

    /**
     * Lock the quota and require its usage to fit a capacity of zero before deleting it.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    private function deleteQuota(Model $record): void
    {
        $this->quotas->lockForSubdivisions([$record->subdivision_id]);
        $quota = SubdivisionQuota::query()->lockForUpdate()->findOrFail($record->id);
        $this->quotas->assertQuotaNotBelowUsage($quota->setAttribute('quota', 0));
        $quota->delete();
    }

    /**
     * Delete the institution only when no application or intern, including soft-deleted interns,
     * references it.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function deleteInstitution(Model $record): void
    {
        if ($record->applications()->exists() || $record->interns()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => 'Institusi yang telah digunakan tidak dapat dihapus.']);
        }
        $record->delete();
    }

    /**
     * Require no placements including soft-deleted ones, deactivate the account and delete the supervisor
     * profile.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function deleteSupervisor(Model $record): void
    {
        if ($record->placements()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => __('terms.supervisor').' yang memiliki penempatan tidak dapat dihapus.']);
        }
        $record->user->update(['is_active' => false]);
        $record->delete();
    }

    /**
     * Delete an attendance location only when no placement, including soft-deleted ones, uses it.
     *
     * @param Model $record Master data record to modify, or null for a create operation where supported.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function deleteLocation(Model $record): void
    {
        if ($record->placements()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => 'Lokasi yang telah digunakan pada penempatan tidak dapat dihapus.']);
        }
        $record->delete();
    }

    /**
     * Look up the record in the model selected by the supported resource key.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @param int $recordId Primary key of the requested master data or audit record, as applicable.
     * @return Model
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    private function findRecord(string $resource, int $recordId): Model
    {
        $class = match ($resource) {
            'divisions' => Division::class, 'subdivisions' => Subdivision::class,
            'quotas' => SubdivisionQuota::class, 'institutions' => Institution::class,
            'supervisors' => Supervisor::class, 'locations' => AttendanceLocation::class,
            'grade-components' => GradeComponent::class, 'renstra' => RenstraItem::class,
        };

        return $class::query()->findOrFail($recordId);
    }

    /**
     * Return the localized SDMK page title for the resource.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @return string
     */
    private function title(string $resource): string
    {
        return match ($resource) {
            'divisions' => 'Bidang', 'subdivisions' => 'Sub-bidang', 'quotas' => 'Kuota Sub-bidang',
            'institutions' => 'Institusi', 'supervisors' => __('terms.supervisor'), 'locations' => 'Lokasi Presensi',
            'grade-components' => 'Komponen Nilai', 'renstra' => 'Renstra',
        };
    }

    /**
     * Reject unknown resource keys before selecting a master data model.
     *
     * @param string $resource Supported SDMK master data resource key.
     * @return void
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function ensureResource(string $resource): void
    {
        abort_unless(in_array($resource, self::RESOURCES, true), 404);
    }
}
