<?php

namespace App\Services;

use App\Enums\ActivityLogStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Authorization\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Coordinates SDMK and supervisor bulk decisions by applying Gate and delegating individual writes to
 * application and supervisor services.
 */
class BulkDecisionService
{
    /**
     * Bind the per-record review workflows and the bulk audit writer.
     *
     * @param SupervisorPortalService $supervisor Per-record supervisor workflow used for pending decisions.
     * @param ApplicationWorkflowService $applications Per-application SDMK rejection and placement workflow.
     * @param AuditLogger $audit Audit writer for attributable domain operations.
     */
    public function __construct(
        private readonly SupervisorPortalService $supervisor,
        private readonly ApplicationWorkflowService $applications,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Select pending accessible records by deduplicated explicit IDs or filtered select-all, with a
     * 200-result cap in select-all mode. Requery and lock each row in its own transaction, then report
     * successes and skipped records independently. Write one summary audit entry.
     *
     * @param string $module Supported bulk action key that identifies the record type and workflow.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @param array $data Decision, optional reason, filters and either explicit IDs or select-all.
     * @return array{success:int,skipped:array<int,array{name:string,reason:string}>,skipped_count:int,truncated:bool}
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     */
    public function run(string $module, User $actor, array $data): array
    {
        abort_unless(in_array($module, ['activity-logs', 'outside-radius', 'corrections', 'leaves', 'applications'], true), 404);
        $query = $this->query($module, $actor);
        $filter = $data['filter'] ?? [];
        $this->applyFilter($module, $query, $filter);

        if (! empty($data['select_all'])) {
            $totalMatches = (clone $query)->count();
            $matches = (clone $query)->orderBy('id')->limit(201)->get();
            $truncated = $totalMatches > 200;
            $records = $matches->take(200);
            $notFound = [];
        } else {
            $ids = array_values(array_unique(array_map('intval', $data['ids'] ?? [])));
            $records = (clone $query)->whereIn('id', $ids)->orderBy('id')->get()->keyBy('id');
            $truncated = false;
            $notFound = array_values(array_diff($ids, $records->keys()->map(/** Normalize matched record IDs for the missing-selection comparison. */ fn ($id) => (int) $id)->all()));
        }

        $success = 0;
        $skipped = [];
        foreach ($notFound as $id) {
            $skipped[] = ['name' => "Data #{$id}", 'reason' => 'Tidak ditemukan, sudah diproses, atau di luar akses.'];
        }
        foreach ($records as $record) {
            try {
                DB::transaction(/** Recheck scope and acquire the row lock before attempting each decision. */ function () use ($module, $record, $actor, $data): void {
                    $locked = $this->query($module, $actor)->whereKey($record->getKey())->lockForUpdate()->first();
                    if (! $locked) {
                        throw new \RuntimeException('Data sudah diproses atau tidak lagi dapat diakses.');
                    }
                    $this->process($module, $locked, $actor, $data);
                });
                $success++;
            } catch (Throwable $exception) {
                $skipped[] = [
                    'name' => $this->safeName($module, $record),
                    'reason' => $this->safeReason($exception),
                ];
            }
        }

        $unprocessed = $truncated ? max(0, $totalMatches - 200) : 0;
        if ($unprocessed) {
            $skipped[] = ['name' => "{$unprocessed} data lainnya", 'reason' => 'Batas 200 data per aksi tercapai; proses kembali untuk sisanya.'];
        }
        $skippedCount = count($skipped) - ($unprocessed > 0 ? 1 : 0) + $unprocessed;
        $this->audit->log('bulk_'.$module.'_'.$data['decision'], $this->tableName($module), null, null, [
            'success_count' => $success,
            'skipped_count' => $skippedCount,
            'filter' => $filter,
            'select_all' => (bool) ($data['select_all'] ?? false),
        ], $actor->id);

        return ['success' => $success, 'skipped' => $skipped, 'skipped_count' => $skippedCount, 'truncated' => $truncated];
    }

    /**
     * Resolve pending applications and verify each before delegating acceptance. Apply the preferred
     * subdivision, shared supervisor and attendance location, and requested or overridden placement
     * dates. Convert per-application failures to skip reasons and audit the result. Select-all processes
     * at most 200.
     *
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @param array $data Selection, supervisor and attendance location, plus requested-period flag or date overrides.
     * @return array{success:int,skipped:array<int,array{name:string,reason:string}>,skipped_count:int,truncated:bool}
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @see ApplicationWorkflowService::accept()
     */
    public function acceptApplications(User $actor, array $data): array
    {
        Gate::authorize('viewAny', Application::class);
        $query = $this->query('applications', $actor);
        $filter = $data['filter'] ?? [];
        $this->applyFilter('applications', $query, $filter);
        if (! empty($data['select_all'])) {
            $totalMatches = (clone $query)->count();
            $matches = (clone $query)->orderBy('id')->limit(201)->get();
            $truncated = $totalMatches > 200;
            $records = $matches->take(200);
            $missing = [];
        } else {
            $ids = array_values(array_unique(array_map('intval', $data['ids'] ?? [])));
            $records = (clone $query)->whereIn('id', $ids)->orderBy('id')->get()->keyBy('id');
            $truncated = false;
            $missing = array_values(array_diff($ids, $records->keys()->map(/** Normalize matched application IDs for the missing-selection comparison. */ fn ($id) => (int) $id)->all()));
        }
        $success = 0;
        $skipped = array_map(/** Describe an unavailable application without exposing its details. */ fn ($id) => ['name' => "Pengajuan #{$id}", 'reason' => 'Tidak ditemukan, sudah diproses, atau di luar akses.'], $missing);
        $useRequested = filter_var($data['use_requested_period'] ?? true, FILTER_VALIDATE_BOOLEAN);
        foreach ($records as $application) {
            try {
                Gate::authorize('verify', $application);
                $this->applications->accept($application, [
                    'subdivision_id' => $application->preferred_subdivision_id,
                    'supervisor_id' => $data['supervisor_id'],
                    'attendance_location_id' => $data['attendance_location_id'],
                    'start_date' => $useRequested ? $application->requested_start_date->toDateString() : $data['start_date'],
                    'end_date' => $useRequested ? $application->requested_end_date->toDateString() : $data['end_date'],
                ], bulk: true);
                $success++;
            } catch (Throwable $exception) {
                $reason = $exception instanceof ValidationException
                    ? (collect($exception->errors())->flatten()->first() ?? 'Validasi gagal.')
                    : 'Sudah diproses atau gagal diproses.';
                if (str_contains(mb_strtolower($reason), 'penuh')) {
                    $reason = 'Kuota penuh.';
                }
                $skipped[] = ['name' => $application->full_name, 'reason' => $reason];
            }
        }
        $unprocessed = $truncated ? max(0, $totalMatches - 200) : 0;
        if ($unprocessed) {
            $skipped[] = ['name' => "{$unprocessed} data lainnya", 'reason' => 'Batas 200 data per aksi tercapai; proses kembali untuk sisanya.'];
        }
        $skippedCount = count($skipped) - ($unprocessed > 0 ? 1 : 0) + $unprocessed;
        $this->audit->log('bulk_applications_accept', 'applications', null, null, [
            'success_count' => $success, 'skipped_count' => $skippedCount, 'filter' => $filter,
            'select_all' => (bool) ($data['select_all'] ?? false),
        ], $actor->id);

        return ['success' => $success, 'skipped' => $skipped, 'skipped_count' => $skippedCount, 'truncated' => $truncated];
    }

    /**
     * Apply module-specific search and optional application status to the pending record query. Blank
     * search leaves the text predicate absent.
     *
     * @param string $module Supported bulk action key that identifies the record type and workflow.
     * @param Builder $query Already scoped query to narrow with the current list filters.
     * @param array<string, mixed> $filter List filters, including optional search text and application status.
     * @return void
     */
    private function applyFilter(string $module, Builder $query, array $filter): void
    {
        $search = trim((string) ($filter['search'] ?? ''));

        if ($module === 'applications') {
            $query->when(($filter['status'] ?? '') !== '', /** Apply the requested application status when supplied. */ fn (Builder $q) => $q->where('status', $filter['status']));
            if ($search !== '') {
                $query->search($search);
            }

            return;
        }

        if ($search === '') {
            return;
        }

        match ($module) {
            'activity-logs' => $query->where(/** Group activity description, intern and task search conditions. */ fn (Builder $q) => $q
                ->where('description', 'like', "%{$search}%")
                ->orWhereHas('placement.intern.user', /** Search the activity's intern name. */ fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhereHas('task', /** Search the linked task title. */ fn (Builder $t) => $t->where('title', 'like', "%{$search}%"))),
            'outside-radius' => $query->where(/** Group intern and attendance location search conditions. */ fn (Builder $q) => $q
                ->whereHas('placement.intern.user', /** Search the attendance intern name. */ fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhereHas('placement.attendanceLocation', /** Search the attendance location name. */ fn (Builder $l) => $l->where('name', 'like', "%{$search}%"))),
            'corrections' => $query->where(/** Group correction reason and intern search conditions. */ fn (Builder $q) => $q
                ->where('reason', 'like', "%{$search}%")
                ->orWhereHas('attendance.placement.intern.user', /** Search the corrected attendance's intern name. */ fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))),
            'leaves' => $query->where(/** Group leave reason and intern search conditions. */ fn (Builder $q) => $q
                ->where('reason', 'like', "%{$search}%")
                ->orWhereHas('placement.intern.user', /** Search the leave applicant's name. */ fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))),
        };
    }

    /**
     * Build the pending application query after Gate authorization or scope supervisor modules to
     * assigned active placements.
     *
     * @param string $module Supported bulk action key that identifies the record type and workflow.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @return Builder
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function query(string $module, User $actor): Builder
    {
        if ($module === 'applications') {
            Gate::authorize('viewAny', Application::class);

            return Application::query()->with('preferredSubdivision')->where('status', ApplicationStatus::SUBMITTED);
        }
        $placementIds = $this->supervisor->activePlacements($actor)->select('id');

        return match ($module) {
            'activity-logs' => ActivityLog::query()->with('placement.intern.user')->where('status', ActivityLogStatus::SUBMITTED)->whereIn('placement_id', $placementIds),
            'outside-radius' => Attendance::query()->with('placement.intern.user')->where('status', AttendanceStatus::OUTSIDERADIUS)->where('approval_status', ApprovalStatus::PENDING)->whereIn('placement_id', $placementIds),
            'corrections' => AttendanceCorrection::query()->with('attendance.placement.intern.user')->where('status', ApprovalStatus::PENDING)->whereHas('attendance', /** Scope pending corrections through their attendance placement. */ fn (Builder $q) => $q->whereIn('placement_id', $placementIds)),
            'leaves' => LeaveRequest::query()->with('placement.intern.user')->where('status', ApprovalStatus::PENDING)->whereIn('placement_id', $placementIds),
        };
    }

    /**
     * Authorize and apply one module decision. Applications support rejection here; placement acceptance
     * uses acceptApplications.
     *
     * @param string $module Supported bulk action key that identifies the record type and workflow.
     * @param object $record Scoped record selected for the current bulk module.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @param array $data Validated decision and rejection reason from the bulk form.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function process(string $module, object $record, User $actor, array $data): void
    {
        $decision = $data['decision'];
        $reason = $decision === 'reject' ? $data['reason'] : null;
        if ($module === 'applications') {
            if ($decision !== 'reject') {
                throw ValidationException::withMessages(['decision' => 'Gunakan aksi Terima & Tempatkan untuk menerima pengajuan.']);
            }
            Gate::authorize('verify', $record);
            $this->applications->reject($record, $reason);

            return;
        }

        if ($module === 'activity-logs') {
            Gate::authorize('validateLog', $record);
            $this->supervisor->decideActivityLog($actor, $record, $decision, $reason);
        } elseif ($module === 'outside-radius') {
            Gate::authorize('approve', $record);
            $this->supervisor->decideAttendance($actor, $record, $decision, $reason);
        } elseif ($module === 'corrections') {
            Gate::authorize('approve', $record->attendance);
            $this->supervisor->decideCorrection($actor, $record, $decision, $reason);
        } else {
            Gate::authorize('process', $record);
            $this->supervisor->decideLeave($actor, $record, $decision, $reason);
        }
    }

    /**
     * Return the applicant or intern display name for the skip report, with an ID fallback when the
     * placement relation cannot resolve.
     *
     * @param string $module Supported bulk action key that identifies the record type and workflow.
     * @param object $record Scoped record selected for the current bulk module.
     * @return string
     */
    private function safeName(string $module, object $record): string
    {
        if ($module === 'applications') {
            return $record->full_name;
        }
        $placement = $module === 'outside-radius' ? $record->placement : ($module === 'corrections' ? $record->attendance?->placement : $record->placement);

        return $placement?->intern?->user?->name ?? 'Data #'.$record->getKey();
    }

    /**
     * Expose the first validation message, an authorization message or a generic failure reason without
     * exposing other exception details.
     *
     * @param Throwable $exception Per-record error to translate for the bulk result.
     * @return string
     */
    private function safeReason(Throwable $exception): string
    {
        return $exception instanceof ValidationException
            ? collect($exception->errors())->flatten()->first() ?? 'Validasi gagal.'
            : ($exception instanceof AuthorizationException ? 'Tidak diizinkan.' : 'Sudah diproses atau gagal diproses.');
    }

    /**
     * Map the module to the audit table name, defaulting to applications.
     *
     * @param string $module Supported bulk action key that identifies the record type and workflow.
     * @return string
     */
    private function tableName(string $module): string
    {
        return match ($module) {
            'activity-logs' => 'activity_logs', 'outside-radius' => 'attendances',
            'corrections' => 'attendance_corrections', 'leaves' => 'leave_requests', default => 'applications',
        };
    }
}
