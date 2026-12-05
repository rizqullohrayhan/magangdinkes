<?php

namespace App\Services;

use App\Enums\ActivityLogStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\FinalReportStatus;
use App\Enums\LeaveType;
use App\Enums\PlacementStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\RenstraItem;
use App\Models\Supervisor;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupervisorPortalService
{
    public function supervisor(User $user): Supervisor
    {
        return $user->supervisor ?? abort(403);
    }

    public function activePlacements(User $user): Builder
    {
        return Placement::query()->active()->where('supervisor_id', $this->supervisor($user)->id);
    }

    public function placement(User $user, int $placementId): Placement
    {
        return $this->activePlacements($user)->whereKey($placementId)->firstOrFail();
    }

    public function internPlacements(User $user)
    {
        $placements = $this->activePlacements($user)
            ->with(['intern.user', 'subdivision.division'])
            ->withCount(['attendances', 'activityLogs', 'tasks as active_tasks_count' => fn (Builder $q) => $q->where('status', '!=', TaskStatus::DONE)])
            ->orderBy('start_date')->get();

        $validCounts = Attendance::query()->selectRaw('placement_id, COUNT(*) as aggregate')
            ->whereIn('placement_id', $placements->modelKeys())
            ->where(function (Builder $q): void {
                $q->whereIn('status', [AttendanceStatus::PRESENT, AttendanceStatus::LATE])
                    ->orWhere(fn (Builder $q2) => $q2->where('status', AttendanceStatus::OUTSIDERADIUS)->where('approval_status', ApprovalStatus::APPROVED));
            })->groupBy('placement_id')->pluck('aggregate', 'placement_id');

        return $placements->each(function (Placement $placement) use ($validCounts): void {
            $placement->setAttribute('valid_attendances_count', (int) $validCounts->get($placement->id, 0));
            $placement->setAttribute('attendance_percent', $placement->attendances_count > 0
                ? (int) round(($placement->valid_attendances_count / $placement->attendances_count) * 100) : 0);
        });
    }

    public function pendingAttendances(User $user)
    {
        return Attendance::query()->with(['placement.intern.user', 'placement.attendanceLocation'])
            ->whereIn('placement_id', $this->activePlacements($user)->select('id'))
            ->where('status', AttendanceStatus::OUTSIDERADIUS)->where('approval_status', ApprovalStatus::PENDING)
            ->latest('date')->paginate(20);
    }

    public function pendingCorrections(User $user)
    {
        return AttendanceCorrection::query()->with(['attendance.placement.intern.user'])
            ->whereHas('attendance', fn (Builder $q) => $q->whereIn('placement_id', $this->activePlacements($user)->select('id')))
            ->where('status', ApprovalStatus::PENDING)->latest()->paginate(20);
    }

    public function pendingLeaves(User $user)
    {
        return LeaveRequest::query()->with(['placement.intern.user'])
            ->whereIn('placement_id', $this->activePlacements($user)->select('id'))
            ->where('status', ApprovalStatus::PENDING)->orderBy('start_date')->paginate(20);
    }

    public function pendingActivityLogs(User $user)
    {
        return ActivityLog::query()->with(['placement.intern.user', 'task'])
            ->whereIn('placement_id', $this->activePlacements($user)->select('id'))
            ->where('status', ActivityLogStatus::SUBMITTED)->latest('date')->paginate(20);
    }

    public function finalReports(User $user)
    {
        return FinalReport::query()->with(['placement.intern.user', 'placement.finalReportProducts'])
            ->whereHas('placement', fn (Builder $query) => $query
                ->where('supervisor_id', $this->supervisor($user)->id)
                ->whereIn('status', [PlacementStatus::ACTIVE, PlacementStatus::COMPLETED]))
            ->whereRaw('version = (select MAX(latest_reports.version) from final_reports as latest_reports where latest_reports.placement_id = final_reports.placement_id)')
            ->orderByDesc('created_at')->get();
    }

    public function taskBoard(User $user)
    {
        return Task::query()->with(['project', 'assignee.intern.user', 'comments.user', 'links'])
            ->whereIn('assigned_to', $this->activePlacements($user)->select('id'))
            ->orderBy('due_date')->get();
    }

    public function moveAssignedTask(User $user, Task $task, TaskStatus $status, int $progress): Task
    {
        abort_unless($task->assigned_to !== null && $this->activePlacements($user)->whereKey($task->assigned_to)->exists(), 403);
        $task->update(['status' => $status, 'progress' => $progress]);

        return $task->fresh();
    }

    public function commentAssignedTask(User $user, Task $task, string $body): TaskComment
    {
        abort_unless($task->assigned_to !== null && $this->activePlacements($user)->whereKey($task->assigned_to)->exists(), 403);

        return $task->comments()->create(['user_id' => $user->id, 'body' => $body]);
    }

    public function decideAttendance(User $user, Attendance $attendance, string $decision, ?string $reason): Attendance
    {
        return DB::transaction(function () use ($user, $attendance, $decision, $reason): Attendance {
            $record = Attendance::query()->with('placement')->whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            $this->assertPendingPlacement($user, $record->placement, $record->approval_status === ApprovalStatus::PENDING && $record->status === AttendanceStatus::OUTSIDERADIUS);
            $approved = $decision === 'approve';
            $record->update([
                'approval_status' => $approved ? ApprovalStatus::APPROVED : ApprovalStatus::REJECTED,
                'approved_by' => $user->id, 'approved_at' => now(),
                'status' => $approved ? $this->attendanceStatus($record->check_in_at) : AttendanceStatus::ABSENT,
                'note' => $approved ? null : $reason,
            ]);
            app(AuditLogger::class)->log(
                $approved ? 'attendance_approved' : 'attendance_rejected',
                'attendances',
                $record->id,
                ['approval_status' => ApprovalStatus::PENDING->value],
                ['approval_status' => $record->approval_status->value, 'status' => $record->status->value, 'note' => $record->note],
                $user->id,
            );

            return $record->fresh();
        });
    }

    public function decideCorrection(User $user, AttendanceCorrection $correction, string $decision, ?string $reason): AttendanceCorrection
    {
        return DB::transaction(function () use ($user, $correction, $decision, $reason): AttendanceCorrection {
            $record = AttendanceCorrection::query()->with('attendance.placement')->whereKey($correction->id)->lockForUpdate()->firstOrFail();
            $attendance = Attendance::query()->whereKey($record->attendance_id)->lockForUpdate()->firstOrFail();
            $this->assertPendingPlacement($user, $attendance->placement, $record->status === ApprovalStatus::PENDING);
            $approved = $decision === 'approve';
            if ($approved) {
                $attendance->update([
                    'check_in_at' => $record->proposed_check_in_at ?? $attendance->check_in_at,
                    'check_out_at' => $record->proposed_check_out_at ?? $attendance->check_out_at,
                    'status' => $this->attendanceStatus($record->proposed_check_in_at ?? $attendance->check_in_at),
                    'approval_status' => ApprovalStatus::APPROVED,
                    'approved_by' => $user->id, 'approved_at' => now(),
                ]);
            }
            $record->update([
                'status' => $approved ? ApprovalStatus::APPROVED : ApprovalStatus::REJECTED,
                'processed_by' => $user->id, 'processed_at' => now(), 'note' => $approved ? null : $reason,
            ]);
            app(AuditLogger::class)->log(
                $approved ? 'correction_approved' : 'correction_rejected',
                'attendance_corrections',
                $record->id,
                ['status' => ApprovalStatus::PENDING->value],
                ['status' => $record->status->value, 'note' => $record->note],
                $user->id,
            );

            return $record->fresh();
        });
    }

    public function decideLeave(User $user, LeaveRequest $leave, string $decision, ?string $reason): LeaveRequest
    {
        return DB::transaction(function () use ($user, $leave, $decision, $reason): LeaveRequest {
            $record = LeaveRequest::query()->with('placement')->whereKey($leave->id)->lockForUpdate()->firstOrFail();
            $this->assertPendingPlacement($user, $record->placement, $record->status === ApprovalStatus::PENDING);
            $approved = $decision === 'approve';
            $processedAt = now();
            if ($approved) {
                Placement::query()->whereKey($record->placement_id)->lockForUpdate()->firstOrFail();
                $workingDays = app(SettingService::class)->getArray('working_days', ['1', '2', '3', '4', '5']);
                $date = $record->start_date->copy();
                while ($date->lte($record->end_date)) {
                    if (in_array((string) $date->isoWeekday(), $workingDays, true)) {
                        $attendance = Attendance::query()->where('placement_id', $record->placement_id)
                            ->whereDate('date', $date->toDateString())->lockForUpdate()->first();
                        $attributes = [
                            'status' => $record->type === LeaveType::SICK ? AttendanceStatus::SICK : AttendanceStatus::PERMISSION,
                            'approval_status' => ApprovalStatus::APPROVED, 'approved_by' => $user->id,
                            'approved_at' => $processedAt, 'note' => $record->reason,
                        ];
                        if ($attendance) {
                            $attendance->update($attributes);
                        } else {
                            Attendance::query()->create($attributes + ['placement_id' => $record->placement_id, 'date' => $date->toDateString()]);
                        }
                    }
                    $date->addDay();
                }
            }
            $record->update([
                'status' => $approved ? ApprovalStatus::APPROVED : ApprovalStatus::REJECTED,
                'processed_by' => $user->id, 'processed_at' => $processedAt, 'note' => $approved ? null : $reason,
            ]);
            app(AuditLogger::class)->log(
                $approved ? 'leave_approved' : 'leave_rejected',
                'leave_requests',
                $record->id,
                ['status' => ApprovalStatus::PENDING->value],
                ['status' => $record->status->value, 'note' => $record->note],
                $user->id,
            );

            return $record->fresh();
        });
    }

    public function decideActivityLog(User $user, ActivityLog $log, string $decision, ?string $reason): ActivityLog
    {
        return DB::transaction(function () use ($user, $log, $decision, $reason): ActivityLog {
            $record = ActivityLog::query()->with('placement')->whereKey($log->id)->lockForUpdate()->firstOrFail();
            $this->assertPendingPlacement($user, $record->placement, $record->status === ActivityLogStatus::SUBMITTED);
            $record->update([
                'status' => $decision === 'approve' ? ActivityLogStatus::APPROVED : ActivityLogStatus::REJECTED,
                'supervisor_note' => $decision === 'approve' ? null : $reason,
                'validated_by' => $user->id, 'validated_at' => now(),
            ]);
            app(AuditLogger::class)->log(
                $decision === 'approve' ? 'activity_log_approved' : 'activity_log_rejected',
                'activity_logs',
                $record->id,
                ['status' => ActivityLogStatus::SUBMITTED->value],
                ['status' => $record->status->value, 'supervisor_note' => $record->supervisor_note],
                $user->id,
            );

            return $record->fresh();
        });
    }

    public function decideFinalReport(User $user, FinalReport $report, string $decision, ?string $revisionNote): FinalReport
    {
        return DB::transaction(function () use ($user, $report, $decision, $revisionNote): FinalReport {
            $placement = Placement::query()->lockForUpdate()->findOrFail($report->placement_id);
            abort_unless($placement && $placement->status === PlacementStatus::ACTIVE
                && (int) $placement->supervisor_id === (int) $this->supervisor($user)->id, 403);
            $latest = $placement->finalReports()->orderByDesc('version')->lockForUpdate()->first();
            abort_unless($latest?->id === $report->id && $latest->status === FinalReportStatus::SUBMITTED, 403);
            $latest->update([
                'status' => $decision === 'approve' ? FinalReportStatus::APPROVED : FinalReportStatus::REVISION,
                'revision_note' => $decision === 'revision' ? $revisionNote : null,
                'reviewed_by' => $user->id, 'reviewed_at' => now(),
            ]);

            return $latest->fresh();
        });
    }

    public function projects(User $user)
    {
        $placementIds = $this->activePlacements($user)->select('id');

        return Project::query()->where('created_by', $user->id)
            ->where('subdivision_id', $this->supervisor($user)->subdivision_id)
            ->withCount(['members as members_count' => fn (Builder $q) => $q->whereIn('placements.id', $placementIds)])
            ->with([
                'renstraItem',
                'members' => fn (Relation $q) => $q->whereIn('placements.id', $placementIds)->with('intern.user'),
                'tasks' => fn (Relation $q) => $q->whereIn('assigned_to', $placementIds)->with(['assignee.intern.user', 'comments.user']),
            ])->latest()->paginate(15);
    }

    /** @return Collection<int, RenstraItem> */
    public function availableRenstraItems(): Collection
    {
        return RenstraItem::query()->active()->orderBy('program_name')->orderBy('code')->get();
    }

    public function project(User $user, Project $project): Project
    {
        abort_unless((int) $project->created_by === (int) $user->id, 403);

        return $project->load(['members.intern.user', 'tasks.assignee.intern.user', 'tasks.comments.user']);
    }

    public function createProject(User $user, array $data): Project
    {
        return DB::transaction(fn () => Project::query()->create([
            ...$data, 'subdivision_id' => $this->supervisor($user)->subdivision_id,
            'created_by' => $user->id, 'status' => $data['status'] ?? ProjectStatus::ONGOING,
        ]));
    }

    public function updateProject(User $user, Project $project, array $data): Project
    {
        return DB::transaction(function () use ($user, $project, $data): Project {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertOwnProject($user, $project);
            $project->update(collect($data)->only(['name', 'description', 'start_date', 'due_date', 'status', 'renstra_item_id', 'tracking_url'])->all());

            return $project;
        });
    }

    public function deleteProject(User $user, Project $project): void
    {
        $this->assertOwnProject($user, $project);
        DB::transaction(function () use ($project): void {
            $project->tasks()->delete();
            $project->members()->detach();
            $project->delete();
        });
    }

    public function addProjectMember(User $user, Project $project, int $placementId): void
    {
        $this->assertOwnProject($user, $project);
        $placement = $this->placement($user, $placementId);
        abort_unless((int) $placement->subdivision_id === (int) $project->subdivision_id, 422, 'Peserta harus berasal dari sub-bidang project.');
        if (! $project->members()->whereKey($placement->id)->exists()) {
            DB::transaction(function () use ($project, $placement, $user): void {
                $project->members()->attach($placement->id);
                app(AuditLogger::class)->log('project_member_added', 'project_members', $placement->id, null, [
                    'project_id' => $project->id, 'placement_id' => $placement->id,
                ], $user->id);
            });
        }
    }

    public function removeProjectMember(User $user, Project $project, int $placementId): void
    {
        $this->assertOwnProject($user, $project);
        $this->placement($user, $placementId);
        if ($project->tasks()->where('assigned_to', $placementId)->exists()) {
            throw ValidationException::withMessages(['placement_id' => 'Pindahkan tugas anggota ini sebelum menghapusnya dari project.']);
        }
        DB::transaction(function () use ($project, $placementId, $user): void {
            $project->members()->detach($placementId);
            app(AuditLogger::class)->log('project_member_removed', 'project_members', $placementId, [
                'project_id' => $project->id, 'placement_id' => $placementId,
            ], null, $user->id);
        });
    }

    public function createTask(User $user, Project $project, array $data): Task
    {
        $this->assertOwnProject($user, $project);
        $this->assertTaskAssignee($user, $project, $data['assigned_to'] ?? null);

        return $project->tasks()->create($data + ['status' => TaskStatus::TODO, 'progress' => 0]);
    }

    public function updateTask(User $user, Project $project, Task $task, array $data): Task
    {
        $this->assertOwnProject($user, $project);
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        $this->assertTaskAssignee($user, $project, array_key_exists('assigned_to', $data) ? $data['assigned_to'] : $task->assigned_to);
        $task->update($data);

        return $task->fresh();
    }

    public function deleteTask(User $user, Project $project, Task $task): void
    {
        $this->assertOwnProject($user, $project);
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        $task->delete();
    }

    public function commentTask(User $user, Project $project, Task $task, string $body): TaskComment
    {
        $this->assertOwnProject($user, $project);
        abort_unless((int) $task->project_id === (int) $project->id, 404);

        return $task->comments()->create(['user_id' => $user->id, 'body' => $body]);
    }

    private function assertTaskAssignee(User $user, Project $project, mixed $placementId): void
    {
        if ($placementId === null || $placementId === '') {
            throw ValidationException::withMessages(['assigned_to' => 'Pilih peserta aktif yang menjadi anggota project.']);
        }
        $this->placement($user, (int) $placementId);
        abort_unless($project->members()->whereKey($placementId)->exists(), 422, 'Penugasan hanya dapat diberikan kepada anggota project.');
    }

    private function assertOwnProject(User $user, Project $project): void
    {
        abort_unless((int) $project->created_by === (int) $user->id && (int) $project->subdivision_id === (int) $this->supervisor($user)->subdivision_id, 403);
    }

    private function assertPendingPlacement(User $user, ?Placement $placement, bool $pending): void
    {
        abort_unless($pending && $placement && $placement->status === PlacementStatus::ACTIVE
            && (int) $placement->supervisor_id === (int) $this->supervisor($user)->id, 403);
    }

    private function attendanceStatus(?Carbon $checkIn): AttendanceStatus
    {
        if ($checkIn === null) {
            return AttendanceStatus::ABSENT;
        }
        $settings = app(SettingService::class);
        $threshold = Carbon::parse($checkIn->toDateString().' '.$settings->getString('check_in_time', '08:00'))
            ->addMinutes($settings->getInt('late_tolerance_minutes', 15));

        return $checkIn->gt($threshold) ? AttendanceStatus::LATE : AttendanceStatus::PRESENT;
    }
}
