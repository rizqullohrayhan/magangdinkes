<?php

namespace App\Services;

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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public const RESOURCES = ['divisions', 'subdivisions', 'quotas', 'institutions', 'supervisors', 'locations', 'grade-components', 'renstra'];

    public function __construct(private readonly SubdivisionQuotaService $quotas) {}

    /** @return array<string, mixed> */
    public function pageData(string $resource): array
    {
        $this->ensureResource($resource);

        $records = match ($resource) {
            'divisions' => Division::query()->withCount('subdivisions')->orderBy('name')->get(),
            'subdivisions' => Subdivision::query()->with('division')->withCount(['quotas', 'placements'])->orderBy('name')->get(),
            'quotas' => SubdivisionQuota::query()->with('subdivision.division')->orderByDesc('period_start')->get(),
            'institutions' => Institution::query()->orderBy('name')->get(),
            'supervisors' => Supervisor::query()->with(['user', 'subdivision.division'])->orderBy('id')->get(),
            'locations' => AttendanceLocation::query()->with('subdivision.division')->orderBy('name')->get(),
            'grade-components' => GradeComponent::query()->ordered()->get(),
            'renstra' => RenstraItem::query()->orderBy('program_name')->orderBy('code')->get(),
        };

        return [
            'resource' => $resource,
            'title' => $this->title($resource),
            'records' => $records,
            'divisions' => Division::query()->active()->orderBy('name')->get(['id', 'name']),
            'subdivisions' => Subdivision::query()->active()->with('division')->orderBy('name')->get(),
            'institutionsTypes' => InstitutionType::cases(),
            'activeWeightTotal' => (float) GradeComponent::query()->active()->sum('weight'),
            'subdivisionQuotaService' => $this->quotas,
        ];
    }

    /** @param array<string, mixed> $data */
    public function create(string $resource, array $data): Model
    {
        $this->ensureResource($resource);

        return DB::transaction(fn (): Model => match ($resource) {
            'divisions' => Division::query()->create($data),
            'subdivisions' => Subdivision::query()->create($data),
            'quotas' => $this->saveQuota(null, $data),
            'institutions' => Institution::query()->create($data),
            'supervisors' => $this->saveSupervisor(null, $data),
            'locations' => AttendanceLocation::query()->create($data),
            'grade-components' => $this->saveGradeComponent(null, $data),
            'renstra' => RenstraItem::query()->create($data),
        });
    }

    /** @param array<string, mixed> $data */
    public function update(string $resource, int $recordId, array $data): Model
    {
        $this->ensureResource($resource);

        return DB::transaction(function () use ($resource, $recordId, $data): Model {
            $record = $this->findRecord($resource, $recordId);

            return match ($resource) {
                'quotas' => $this->saveQuota($record, $data),
                'supervisors' => $this->saveSupervisor($record, $data),
                'grade-components' => $this->saveGradeComponent($record, $data),
                default => $this->updateRecord($record, $data),
            };
        });
    }

    public function delete(string $resource, int $recordId): void
    {
        $this->ensureResource($resource);

        DB::transaction(function () use ($resource, $recordId): void {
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

    private function saveQuota(?Model $record, array $data): SubdivisionQuota
    {
        Subdivision::query()->whereKey($data['subdivision_id'])->lockForUpdate()->firstOrFail();
        $this->quotas->assertNoOverlappingQuota(
            (int) $data['subdivision_id'], $data['period_start'], $data['period_end'], $record?->id
        );

        if ($record === null) {
            $quota = SubdivisionQuota::query()->create($data);
        } else {
            $quota = SubdivisionQuota::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $quota->update($data);
        }

        $this->quotas->assertQuotaNotBelowUsage($quota);

        return $quota;
    }

    private function saveSupervisor(?Model $record, array $data): Supervisor
    {
        if ($record instanceof Supervisor) {
            $record->user->update(['name' => $data['name'], 'email' => $data['email']]);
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
        $user->sendPasswordResetNotification(Password::createToken($user));

        return $supervisor;
    }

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

    private function updateRecord(Model $record, array $data): Model
    {
        $record->update($data);

        return $record;
    }

    private function deleteDivision(Model $record): void
    {
        if ($record->subdivisions()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => 'Bidang yang memiliki sub-bidang tidak dapat dihapus.']);
        }
        $record->delete();
    }

    private function deleteSubdivision(Model $record): void
    {
        if ($record->placements()->withTrashed()->exists() || $record->preferredApplications()->exists()) {
            throw ValidationException::withMessages(['record' => 'Sub-bidang yang sudah dipakai pengajuan atau penempatan tidak dapat dihapus.']);
        }
        $record->delete();
    }

    private function deleteQuota(Model $record): void
    {
        $quota = SubdivisionQuota::query()->lockForUpdate()->findOrFail($record->id);
        $this->quotas->assertQuotaNotBelowUsage($quota->setAttribute('quota', 0));
        $quota->delete();
    }

    private function deleteInstitution(Model $record): void
    {
        if ($record->applications()->exists() || $record->interns()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => 'Institusi yang telah digunakan tidak dapat dihapus.']);
        }
        $record->delete();
    }

    private function deleteSupervisor(Model $record): void
    {
        if ($record->placements()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => __('terms.supervisor').' yang memiliki penempatan tidak dapat dihapus.']);
        }
        $record->user->update(['is_active' => false]);
        $record->delete();
    }

    private function deleteLocation(Model $record): void
    {
        if ($record->placements()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['record' => 'Lokasi yang telah digunakan pada penempatan tidak dapat dihapus.']);
        }
        $record->delete();
    }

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

    private function title(string $resource): string
    {
        return match ($resource) {
            'divisions' => 'Bidang', 'subdivisions' => 'Sub-bidang', 'quotas' => 'Kuota Sub-bidang',
            'institutions' => 'Institusi', 'supervisors' => __('terms.supervisor'), 'locations' => 'Lokasi Presensi',
            'grade-components' => 'Komponen Nilai', 'renstra' => 'Renstra',
        };
    }

    private function ensureResource(string $resource): void
    {
        abort_unless(in_array($resource, self::RESOURCES, true), 404);
    }
}
