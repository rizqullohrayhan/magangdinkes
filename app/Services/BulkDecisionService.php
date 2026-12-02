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

class BulkDecisionService
{
    public function __construct(
        private readonly SupervisorPortalService $supervisor,
        private readonly ApplicationWorkflowService $applications,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{success:int,skipped:array<int,array{name:string,reason:string}>,skipped_count:int,truncated:bool} */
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
            $records = (clone $query)->whereIn('id', $ids)->get()->keyBy('id');
            $truncated = false;
            $notFound = array_values(array_diff($ids, $records->keys()->map(fn ($id) => (int) $id)->all()));
        }

        $success = 0;
        $skipped = [];
        foreach ($notFound as $id) {
            $skipped[] = ['name' => "Data #{$id}", 'reason' => 'Tidak ditemukan, sudah diproses, atau di luar akses.'];
        }
        foreach ($records as $record) {
            try {
                DB::transaction(function () use ($module, $record, $actor, $data): void {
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

    /** @return array{success:int,skipped:array<int,array{name:string,reason:string}>,skipped_count:int,truncated:bool} */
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
            $records = (clone $query)->whereIn('id', $ids)->get()->keyBy('id');
            $truncated = false;
            $missing = array_values(array_diff($ids, $records->keys()->map(fn ($id) => (int) $id)->all()));
        }
        $success = 0;
        $skipped = array_map(fn ($id) => ['name' => "Pengajuan #{$id}", 'reason' => 'Tidak ditemukan, sudah diproses, atau di luar akses.'], $missing);
        $useRequested = filter_var($data['use_requested_period'] ?? true, FILTER_VALIDATE_BOOLEAN);
        foreach ($records as $application) {
            try {
                DB::transaction(function () use ($data, $application, $useRequested): void {
                    $record = Application::query()->where('status', ApplicationStatus::SUBMITTED)->whereKey($application->id)->lockForUpdate()->firstOrFail();
                    Gate::authorize('verify', $record);
                    $start = $useRequested ? $record->requested_start_date->toDateString() : $data['start_date'];
                    $end = $useRequested ? $record->requested_end_date->toDateString() : $data['end_date'];
                    $this->applications->accept($record, [
                        'subdivision_id' => $record->preferred_subdivision_id,
                        'supervisor_id' => $data['supervisor_id'],
                        'attendance_location_id' => $data['attendance_location_id'],
                        'start_date' => $start,
                        'end_date' => $end,
                    ]);
                });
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

    /** @param array<string, mixed> $filter */
    private function applyFilter(string $module, Builder $query, array $filter): void
    {
        $search = trim((string) ($filter['search'] ?? ''));

        if ($module === 'applications') {
            $query->when(($filter['status'] ?? '') !== '', fn (Builder $q) => $q->where('status', $filter['status']));
            if ($search !== '') {
                $query->where(fn (Builder $q) => $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%")
                    ->orWhere('institution_name', 'like', "%{$search}%")
                    ->orWhere('tracking_code', 'like', "%{$search}%"));
            }

            return;
        }

        if ($search === '') {
            return;
        }

        match ($module) {
            'activity-logs' => $query->where(fn (Builder $q) => $q
                ->where('description', 'like', "%{$search}%")
                ->orWhereHas('placement.intern.user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhereHas('task', fn (Builder $t) => $t->where('title', 'like', "%{$search}%"))),
            'outside-radius' => $query->where(fn (Builder $q) => $q
                ->whereHas('placement.intern.user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhereHas('placement.attendanceLocation', fn (Builder $l) => $l->where('name', 'like', "%{$search}%"))),
            'corrections' => $query->where(fn (Builder $q) => $q
                ->where('reason', 'like', "%{$search}%")
                ->orWhereHas('attendance.placement.intern.user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))),
            'leaves' => $query->where(fn (Builder $q) => $q
                ->where('reason', 'like', "%{$search}%")
                ->orWhereHas('placement.intern.user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))),
        };
    }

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
            'corrections' => AttendanceCorrection::query()->with('attendance.placement.intern.user')->where('status', ApprovalStatus::PENDING)->whereHas('attendance', fn (Builder $q) => $q->whereIn('placement_id', $placementIds)),
            'leaves' => LeaveRequest::query()->with('placement.intern.user')->where('status', ApprovalStatus::PENDING)->whereIn('placement_id', $placementIds),
        };
    }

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

    private function safeName(string $module, object $record): string
    {
        if ($module === 'applications') {
            return $record->full_name;
        }
        $placement = $module === 'outside-radius' ? $record->placement : ($module === 'corrections' ? $record->attendance?->placement : $record->placement);

        return $placement?->intern?->user?->name ?? 'Data #'.$record->getKey();
    }

    private function safeReason(Throwable $exception): string
    {
        return $exception instanceof ValidationException
            ? collect($exception->errors())->flatten()->first() ?? 'Validasi gagal.'
            : ($exception instanceof AuthorizationException ? 'Tidak diizinkan.' : 'Sudah diproses atau gagal diproses.');
    }

    private function tableName(string $module): string
    {
        return match ($module) {
            'activity-logs' => 'activity_logs', 'outside-radius' => 'attendances',
            'corrections' => 'attendance_corrections', 'leaves' => 'leave_requests', default => 'applications',
        };
    }
}
