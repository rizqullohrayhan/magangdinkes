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

/**
 * Powers sv.* review and project tools for Pembimbing accounts, using assigned active placements and
 * AuditLogger for decisions.
 */
class SupervisorPortalService
{
    /**
     * Keep completed results available without reopening the active editing workflow.
     *
     * @param User $user Assigned supervisor account.
     * @return Collection<int, Placement> Completed placements with an evaluation.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the profile is missing.
     */
    public function completedEvaluations(User $user): Collection
    {
        return Placement::query()->status(PlacementStatus::COMPLETED)
            ->where('supervisor_id', $this->supervisor($user)->id)
            ->has('evaluation')->with(['intern.user', 'subdivision', 'evaluation'])
            ->latest('end_date')->get();
    }

    /**
     * Resolve the user's supervisor profile or reject access if missing.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return Supervisor
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function supervisor(User $user): Supervisor
    {
        return $user->supervisor ?? abort(403);
    }

    /**
     * Build the active-placement query scoped to the actor's supervisor profile.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return Builder
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function activePlacements(User $user): Builder
    {
        return Placement::query()->active()->where('supervisor_id', $this->supervisor($user)->id);
    }

    /**
     * Load one active placement scoped to the actor's assigned placements.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param int $placementId Primary key of the target placement.
     * @return Placement
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function placement(User $user, int $placementId): Placement
    {
        abort_if(Placement::whereKey($placementId)->where('status', PlacementStatus::CANCELLED)->exists(), 403);

        return $this->activePlacements($user)->whereKey($placementId)->firstOrFail();
    }

    /**
     * Load assigned active placements and counts for the roster. The displayed percentage is valid
     * attendance divided by existing attendance rows, including approved outside-radius rows as valid.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return Collection<int, Placement>
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function internPlacements(User $user)
    {
        $placements = $this->activePlacements($user)
            ->with(['intern.user', 'subdivision.division'])
            ->withCount(['attendances', 'activityLogs', 'tasks as active_tasks_count' => /** Count non-done tasks for the assigned placement roster. */ fn (Builder $q) => $q->where('status', '!=', TaskStatus::DONE)])
            ->orderBy('start_date')->get();

        $validCounts = Attendance::query()->selectRaw('placement_id, COUNT(*) as aggregate')
            ->whereIn('placement_id', $placements->modelKeys())
            ->where(/** Group valid attendance conditions for roster totals. */ function (Builder $q): void {
                $q->whereIn('status', [AttendanceStatus::PRESENT, AttendanceStatus::LATE])
                    ->orWhere(/** Include approved outside-radius attendance in the valid count. */ fn (Builder $q2) => $q2->where('status', AttendanceStatus::OUTSIDERADIUS)->where('approval_status', ApprovalStatus::APPROVED));
            })->groupBy('placement_id')->pluck('aggregate', 'placement_id');

        return $placements->each(/** Attach validity totals and percentage to the roster rows. */ function (Placement $placement) use ($validCounts): void {
            $placement->setAttribute('valid_attendances_count', (int) $validCounts->get($placement->id, 0));
            $placement->setAttribute('attendance_percent', $placement->attendances_count > 0
                ? (int) round(($placement->valid_attendances_count / $placement->attendances_count) * 100) : 0);
        });
    }

    /**
     * Paginate pending outside-radius attendance for assigned active placements, most recent date first.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function pendingAttendances(User $user)
    {
        return Attendance::query()->with(['placement.intern.user', 'placement.attendanceLocation'])
            ->whereIn('placement_id', $this->activePlacements($user)->select('id'))
            ->where('status', AttendanceStatus::OUTSIDERADIUS)->where('approval_status', ApprovalStatus::PENDING)
            ->latest('date')->paginate(20);
    }

    /**
     * Paginate pending attendance corrections for assigned active placements.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function pendingCorrections(User $user)
    {
        return AttendanceCorrection::query()->with(['attendance.placement.intern.user'])
            ->whereHas('attendance', /** Scope attendance corrections to assigned active placements. */ fn (Builder $q) => $q->whereIn('placement_id', $this->activePlacements($user)->select('id')))
            ->where('status', ApprovalStatus::PENDING)->latest()->paginate(20);
    }

    /**
     * Paginate pending leave for assigned active placements by start date.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function pendingLeaves(User $user)
    {
        return LeaveRequest::query()->with(['placement.intern.user'])
            ->whereIn('placement_id', $this->activePlacements($user)->select('id'))
            ->where('status', ApprovalStatus::PENDING)->orderBy('start_date')->paginate(20);
    }

    /**
     * Paginate submitted activity logs for assigned active placements, most recent date first.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function pendingActivityLogs(User $user)
    {
        return ActivityLog::query()->with(['placement.intern.user', 'task'])
            ->whereIn('placement_id', $this->activePlacements($user)->select('id'))
            ->where('status', ActivityLogStatus::SUBMITTED)->latest('date')->paginate(20);
    }

    /**
     * List only the latest report version per assigned active or completed placement with its product
     * details.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return Collection<int, FinalReport>
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function finalReports(User $user)
    {
        return FinalReport::query()->with(['placement.intern.user', 'placement.finalReportProducts'])
            ->whereHas('placement', /** Include reports for assigned active and completed placements. */ fn (Builder $query) => $query
                ->where('supervisor_id', $this->supervisor($user)->id)
                ->whereIn('status', [PlacementStatus::ACTIVE, PlacementStatus::COMPLETED]))
            ->whereRaw('version = (select MAX(latest_reports.version) from final_reports as latest_reports where latest_reports.placement_id = final_reports.placement_id)')
            ->orderByDesc('created_at')->get();
    }

    /**
     * Load tasks assigned to the supervisor's active placements with project, intern, comments and links.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return Collection<int, Task>
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function taskBoard(User $user)
    {
        return Task::query()->with(['project', 'assignee.intern.user', 'comments.user', 'links'])
            ->whereIn('assigned_to', $this->activePlacements($user)->select('id'))
            ->orderBy('due_date')->get();
    }

    /**
     * Persist status and progress only on tasks assigned to an active placement supervised by the actor.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Task $task Task targeted by a progress, link or project operation.
     * @param TaskStatus $status Target enum state to persist.
     * @param int $progress Validated progress value for the task.
     * @return Task
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function moveAssignedTask(User $user, Task $task, TaskStatus $status, int $progress): Task
    {
        abort_unless($task->assigned_to !== null && $this->activePlacements($user)->whereKey($task->assigned_to)->exists(), 403);
        $task->update(['status' => $status, 'progress' => $progress]);

        return $task->fresh();
    }

    /**
     * Add a comment only to tasks assigned to an active placement supervised by the actor.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Task $task Task targeted by a progress, link or project operation.
     * @param string $body Validated comment text.
     * @return TaskComment
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function commentAssignedTask(User $user, Task $task, string $body): TaskComment
    {
        abort_unless($task->assigned_to !== null && $this->activePlacements($user)->whereKey($task->assigned_to)->exists(), 403);

        return $task->comments()->create(['user_id' => $user->id, 'body' => $body]);
    }

    /**
     * Lock a pending outside-radius attendance record for an assigned active placement. Approval
     * reclassifies from check-in time; rejection marks absent. Write reviewer metadata and audit the
     * decision within the transaction.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Attendance $attendance Attendance row being reviewed or corrected.
     * @param string $decision Validated decision value from the workflow form.
     * @param string|null $reason Text explaining the decision, when required by the workflow.
     * @return Attendance
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function decideAttendance(User $user, Attendance $attendance, string $decision, ?string $reason): Attendance
    {
        return DB::transaction(/** Lock and decide a pending outside-radius record. */ function () use ($user, $attendance, $decision, $reason): Attendance {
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

    /**
     * Lock the pending correction and attendance. On approval, replace only supplied timestamps and
     * recalculate status and approval metadata. Save and audit the correction outcome in the same
     * transaction.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param AttendanceCorrection $correction Attendance correction selected for processing.
     * @param string $decision Validated decision value from the workflow form.
     * @param string|null $reason Text explaining the decision, when required by the workflow.
     * @return AttendanceCorrection
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     * @see self::attendanceStatus()
     */
    public function decideCorrection(User $user, AttendanceCorrection $correction, string $decision, ?string $reason): AttendanceCorrection
    {
        return DB::transaction(/** Lock correction and attendance while applying the decision. */ function () use ($user, $correction, $decision, $reason): AttendanceCorrection {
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

    /**
     * Lock the pending leave request and, for approval, the placement and attendance rows. For each
     * configured workday in the inclusive leave period, write approved sick or permission attendance,
     * including updating existing rows. Persist processing metadata and audit the outcome.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param LeaveRequest $leave Leave request selected for processing.
     * @param string $decision Validated decision value from the workflow form.
     * @param string|null $reason Text explaining the decision, when required by the workflow.
     * @return LeaveRequest
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function decideLeave(User $user, LeaveRequest $leave, string $decision, ?string $reason): LeaveRequest
    {
        return DB::transaction(/** Lock leave and write workday attendance when approved. */ function () use ($user, $leave, $decision, $reason): LeaveRequest {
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

    /**
     * Lock a submitted activity log for an assigned active placement, save the validation decision and
     * audit it.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param ActivityLog $log Existing activity log being edited or reviewed, if supplied.
     * @param string $decision Validated decision value from the workflow form.
     * @param string|null $reason Text explaining the decision, when required by the workflow.
     * @return ActivityLog
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function decideActivityLog(User $user, ActivityLog $log, string $decision, ?string $reason): ActivityLog
    {
        return DB::transaction(/** Lock and validate a submitted activity log. */ function () use ($user, $log, $decision, $reason): ActivityLog {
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

    /**
     * Lock the placement and latest report. Require the assigned active placement and the latest
     * submitted version. Approve it or request revision, recording reviewer metadata and any revision
     * note.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param FinalReport $report Report version selected for review.
     * @param string $decision Validated decision value from the workflow form.
     * @param string|null $revisionNote Note explaining changes requested to the final report.
     * @return FinalReport
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function decideFinalReport(User $user, FinalReport $report, string $decision, ?string $revisionNote): FinalReport
    {
        return DB::transaction(/** Lock the placement and latest report version before review. */ function () use ($user, $report, $decision, $revisionNote): FinalReport {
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

    /**
     * Paginate projects created by the actor in their subdivision, loading only members and tasks tied to
     * the actor's active placements.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function projects(User $user)
    {
        $placementIds = $this->activePlacements($user)->select('id');

        return Project::query()->where('created_by', $user->id)
            ->where('subdivision_id', $this->supervisor($user)->subdivision_id)
            ->withCount(['members as members_count' => /** Count project memberships within the supervisor's active placements. */ fn (Builder $q) => $q->whereIn('placements.id', $placementIds)])
            ->with([
                'renstraItem',
                'members' => /** Load project members assigned to the supervisor. */ fn (Relation $q) => $q->whereIn('placements.id', $placementIds)->with('intern.user'),
                'tasks' => /** Load project tasks assigned to the supervisor's placements. */ fn (Relation $q) => $q->whereIn('assigned_to', $placementIds)->with(['assignee.intern.user', 'comments.user']),
            ])->latest()->paginate(15);
    }

    /**
     * List active planning items ordered by program name and code.
     *
     * @return Collection<int, RenstraItem>
     */
    public function availableRenstraItems(): Collection
    {
        return RenstraItem::query()->active()->orderBy('program_name')->orderBy('code')->get();
    }

    /**
     * Load countable members and tasks for a project created by the actor.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @return Project
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function project(User $user, Project $project): Project
    {
        abort_unless((int) $project->created_by === (int) $user->id, 403);

        return $project->load([
            'members' => fn ($q) => $q->countable()->with('intern.user'),
            'tasks' => fn ($q) => $q->whereHas('assignee', fn ($p) => $p->countable())->with(['assignee.intern.user', 'comments.user']),
        ]);
    }

    /**
     * Create a project in the supervisor's subdivision and default status to ongoing in a transaction.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param array $data Project fields accepted by the create form; actor and subdivision are set by the service.
     * @return Project
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function createProject(User $user, array $data): Project
    {
        return DB::transaction(/** Insert a project under the supervisor's own subdivision. */ fn () => Project::query()->create([
            ...$data, 'subdivision_id' => $this->supervisor($user)->subdivision_id,
            'created_by' => $user->id, 'status' => $data['status'] ?? ProjectStatus::ONGOING,
        ]));
    }

    /**
     * Lock a project owned by the supervisor in their subdivision and update only permitted project
     * fields.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param array $data Requested project fields including dates, status, renstra_item_id or tracking_url.
     * @return Project
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function updateProject(User $user, Project $project, array $data): Project
    {
        return DB::transaction(/** Lock and apply changes to an owned project. */ function () use ($user, $project, $data): Project {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assertOwnProject($user, $project);
            $project->update(collect($data)->only(['name', 'description', 'start_date', 'due_date', 'status', 'renstra_item_id', 'tracking_url'])->all());

            return $project;
        });
    }

    /**
     * Require supervisor ownership in the same subdivision, then delete project tasks, detach members and
     * delete the project in a transaction.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @return void
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function deleteProject(User $user, Project $project): void
    {
        $this->assertOwnProject($user, $project);
        DB::transaction(/** Delete project tasks and detach members before deleting the project. */ function () use ($project): void {
            abort_if($project->tasks()->whereHas('assignee', fn ($q) => $q->where('status', PlacementStatus::CANCELLED))->exists(), 403);
            $project->tasks()->delete();
            $project->members()->detach();
            $project->delete();
        });
    }

    /**
     * Require an owned project and active assigned placement in its subdivision. Attach and audit the
     * placement only if membership is missing.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param int $placementId Primary key of the target placement.
     * @return void
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function addProjectMember(User $user, Project $project, int $placementId): void
    {
        $this->assertOwnProject($user, $project);
        $placement = $this->placement($user, $placementId);
        abort_unless((int) $placement->subdivision_id === (int) $project->subdivision_id, 422, 'Peserta harus berasal dari sub-bidang project.');
        if (! $project->members()->whereKey($placement->id)->exists()) {
            DB::transaction(/** Attach the placement and audit project membership. */ function () use ($project, $placement, $user): void {
                $project->members()->attach($placement->id);
                app(AuditLogger::class)->log('project_member_added', 'project_members', $placement->id, null, [
                    'project_id' => $project->id, 'placement_id' => $placement->id,
                ], $user->id);
            });
        }
    }

    /**
     * Require an owned project and active assigned placement with no remaining project tasks, then detach
     * it and audit the change.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param int $placementId Primary key of the target placement.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function removeProjectMember(User $user, Project $project, int $placementId): void
    {
        $this->assertOwnProject($user, $project);
        $this->placement($user, $placementId);
        if ($project->tasks()->where('assigned_to', $placementId)->exists()) {
            throw ValidationException::withMessages(['placement_id' => 'Pindahkan tugas anggota ini sebelum menghapusnya dari project.']);
        }
        DB::transaction(/** Detach the placement and audit project membership. */ function () use ($project, $placementId, $user): void {
            $project->members()->detach($placementId);
            app(AuditLogger::class)->log('project_member_removed', 'project_members', $placementId, [
                'project_id' => $project->id, 'placement_id' => $placementId,
            ], null, $user->id);
        });
    }

    /**
     * Create a task for an active member of the owned project, defaulting to todo and zero progress.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param array $data Validated task fields with the assignee's placement ID.
     * @return Task
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function createTask(User $user, Project $project, array $data): Task
    {
        $this->assertOwnProject($user, $project);
        $this->assertTaskAssignee($user, $project, $data['assigned_to'] ?? null);

        return $project->tasks()->create($data + ['status' => TaskStatus::TODO, 'progress' => 0]);
    }

    /**
     * Require project ownership and a matching task, then validate the new or existing assignee before
     * saving.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param Task $task Task targeted by a progress, link or project operation.
     * @param array $data Validated task changes; the current assignee is used when omitted.
     * @return Task
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function updateTask(User $user, Project $project, Task $task, array $data): Task
    {
        $this->assertOwnProject($user, $project);
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        abort_if($task->assignee?->status === PlacementStatus::CANCELLED, 403);
        $this->assertTaskAssignee($user, $project, array_key_exists('assigned_to', $data) ? $data['assigned_to'] : $task->assigned_to);
        $task->update($data);

        return $task->fresh();
    }

    /**
     * Delete a task only through its owning project and supervisor.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param Task $task Task targeted by a progress, link or project operation.
     * @return void
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function deleteTask(User $user, Project $project, Task $task): void
    {
        $this->assertOwnProject($user, $project);
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        abort_if($task->assignee?->status === PlacementStatus::CANCELLED, 403);
        $task->delete();
    }

    /**
     * Create a task comment only through its owning project and supervisor.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param Task $task Task targeted by a progress, link or project operation.
     * @param string $body Validated comment text.
     * @return TaskComment
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function commentTask(User $user, Project $project, Task $task, string $body): TaskComment
    {
        $this->assertOwnProject($user, $project);
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        abort_if($task->assignee?->status === PlacementStatus::CANCELLED, 403);

        return $task->comments()->create(['user_id' => $user->id, 'body' => $body]);
    }

    /**
     * Require a nonempty placement ID identifying an active assigned project member.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @param mixed $placementId Primary key of the target placement.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function assertTaskAssignee(User $user, Project $project, mixed $placementId): void
    {
        if ($placementId === null || $placementId === '') {
            throw ValidationException::withMessages(['assigned_to' => 'Pilih peserta aktif yang menjadi anggota project.']);
        }
        $this->placement($user, (int) $placementId);
        abort_unless($project->members()->whereKey($placementId)->exists(), 422, 'Penugasan hanya dapat diberikan kepada anggota project.');
    }

    /**
     * Require the actor to have created the project in their supervisor subdivision.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Project $project Project targeted by the supervisor operation.
     * @return void
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function assertOwnProject(User $user, Project $project): void
    {
        abort_unless((int) $project->created_by === (int) $user->id && (int) $project->subdivision_id === (int) $this->supervisor($user)->subdivision_id, 403);
    }

    /**
     * Lock and recheck the active assignment before applying a pending decision.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param Placement|null $placement Placement that owns the records affected by the operation.
     * @param bool $pending Whether the record is in the required pending state.
     * @return void
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function assertPendingPlacement(User $user, ?Placement $placement, bool $pending): void
    {
        $placement = $placement ? Placement::query()->active()->lockForUpdate()->find($placement->id) : null;
        abort_unless($pending && $placement && $placement->status === PlacementStatus::ACTIVE
            && (int) $placement->supervisor_id === (int) $this->supervisor($user)->id, 403);
    }

    /**
     * Classify a missing check-in as absent; otherwise present through the configured arrival time plus
     * tolerance, and late only after that threshold.
     *
     * @param Carbon|null $checkIn Recorded check-in timestamp, or null when absent.
     * @return AttendanceStatus
     */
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
