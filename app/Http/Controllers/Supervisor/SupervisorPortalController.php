<?php

namespace App\Http\Controllers\Supervisor;

use App\DataTables\SupervisorActivityLogDataTable;
use App\DataTables\SupervisorCorrectionDataTable;
use App\DataTables\SupervisorLeaveDataTable;
use App\DataTables\SupervisorOutsideRadiusDataTable;
use App\Enums\Priority;
use App\Enums\PlacementStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervisor\DecisionRequest;
use App\Http\Requests\Supervisor\EvaluationDraftRequest;
use App\Http\Requests\Supervisor\FinalReportDecisionRequest;
use App\Http\Requests\Supervisor\MoveTaskRequest;
use App\Http\Requests\Supervisor\ProjectMemberRequest;
use App\Http\Requests\Supervisor\ProjectRequest;
use App\Http\Requests\Supervisor\TaskCommentRequest;
use App\Http\Requests\Supervisor\TaskRequest;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Task;
use App\Services\EvaluationService;
use App\Services\SettingService;
use App\Services\SupervisorPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves sv.* placement review queues, projects, tasks and evaluations through
 * SupervisorPortalService, EvaluationService and model policies.
 */
class SupervisorPortalController extends Controller
{
    /**
     * Bind the supervisor workflow and evaluation service used by sv.* actions.
     *
     * @param SupervisorPortalService $portal Source of assignment scoping and supervisor review operations.
     * @param EvaluationService $evaluations Handler for scoring and evaluation lock transitions.
     */
    public function __construct(
        private readonly SupervisorPortalService $portal,
        private readonly EvaluationService $evaluations,
    ) {}

    /**
     * Render the assigned active-placement roster using portal data.
     *
     * @return View
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function interns(): View
    {
        return view('sv.interns', [
            'placements' => $this->portal->internPlacements(request()->user()),
            'minAttendance' => app(SettingService::class)->getInt('min_attendance_percent', 80),
        ]);
    }

    /**
     * Check attendance listing permission before returning the supervisor's outside-radius queue JSON.
     *
     * @param SupervisorOutsideRadiusDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function outsideRadiusData(SupervisorOutsideRadiusDataTable $table)
    {
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    /**
     * Render the outside-radius review page.
     *
     * @return View
     */
    public function outsideRadius(): View
    {
        return view('sv.outside-radius');
    }

    /**
     * Authorize approval and verify active placement assignment before streaming the private attendance
     * photo for direction in or out.
     *
     * @param Attendance $attendance Attendance row selected for review, correction or photo access.
     * @param string $type Attendance direction for the route, in or out.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function attendancePhoto(Attendance $attendance, string $type): StreamedResponse
    {
        Gate::authorize('approve', $attendance);
        abort_unless($this->portal->activePlacements(request()->user())->whereKey($attendance->placement_id)->exists(), 403);
        abort_unless(in_array($type, ['in', 'out'], true), 404);
        $path = $type === 'in' ? $attendance->check_in_photo : $attendance->check_out_photo;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    /**
     * Authorize attendance approval and delegate a pending outside-radius decision, then redirect with
     * confirmation.
     *
     * @param DecisionRequest $request Validated decision form request.
     * @param Attendance $attendance Attendance row selected for review, correction or photo access.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function decideAttendance(DecisionRequest $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('approve', $attendance);
        $this->portal->decideAttendance($request->user(), $attendance, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Keputusan presensi berhasil disimpan.');
    }

    /**
     * Render the attendance correction review page.
     *
     * @return View
     */
    public function corrections(): View
    {
        return view('sv.corrections');
    }

    /**
     * Check attendance listing permission before returning the scoped correction queue.
     *
     * @param SupervisorCorrectionDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function correctionsData(SupervisorCorrectionDataTable $table)
    {
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    /**
     * Authorize approval of the underlying attendance and delegate the correction decision.
     *
     * @param DecisionRequest $request Validated decision form request.
     * @param AttendanceCorrection $correction Pending attendance correction selected for review.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function decideCorrection(DecisionRequest $request, AttendanceCorrection $correction): RedirectResponse
    {
        Gate::authorize('approve', $correction->attendance);
        $this->portal->decideCorrection($request->user(), $correction, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Keputusan koreksi presensi berhasil disimpan.');
    }

    /**
     * Render the leave review page.
     *
     * @return View
     */
    public function leaves(): View
    {
        return view('sv.leaves');
    }

    /**
     * Check leave listing permission before returning pending scoped leave rows.
     *
     * @param SupervisorLeaveDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function leavesData(SupervisorLeaveDataTable $table)
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        return $table->response(request());
    }

    /**
     * Authorize leave processing and check active placement assignment before streaming the private
     * attachment.
     *
     * @param LeaveRequest $leave Validated leave form request.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function leaveAttachment(LeaveRequest $leave): StreamedResponse
    {
        Gate::authorize('process', $leave);
        abort_unless($this->portal->activePlacements(request()->user())->whereKey($leave->placement_id)->exists(), 403);
        abort_if(! $leave->attachment_path || ! Storage::disk('local')->exists($leave->attachment_path), 404);

        $disk = Storage::disk('local');

        if ($leave->hasPdfAttachment()) {
            return $disk->response($leave->attachment_path, null, [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($leave->attachment_path);
    }

    /**
     * Authorize leave processing and delegate the decision and any resulting attendance writes.
     *
     * @param DecisionRequest $request Validated decision form request.
     * @param LeaveRequest $leave Validated leave form request.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function decideLeave(DecisionRequest $request, LeaveRequest $leave): RedirectResponse
    {
        Gate::authorize('process', $leave);
        $this->portal->decideLeave($request->user(), $leave, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Keputusan izin/sakit berhasil disimpan.');
    }

    /**
     * Render the activity log validation page.
     *
     * @return View
     */
    public function activityLogs(): View
    {
        return view('sv.activity-logs');
    }

    /**
     * Check activity log listing permission before returning scoped submitted logs.
     *
     * @param SupervisorActivityLogDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function activityLogsData(SupervisorActivityLogDataTable $table)
    {
        Gate::authorize('viewAny', ActivityLog::class);

        return $table->response(request());
    }

    /**
     * Authorize log validation and delegate the decision and audit logging.
     *
     * @param DecisionRequest $request Validated decision form request.
     * @param ActivityLog $log Activity log selected for review or editing.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function decideActivityLog(DecisionRequest $request, ActivityLog $log): RedirectResponse
    {
        Gate::authorize('validateLog', $log);
        $this->portal->decideActivityLog($request->user(), $log, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Validasi log aktivitas berhasil disimpan.');
    }

    /**
     * Display the latest reports for assigned active or completed placements with products.
     *
     * @return View
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function finalReports(): View
    {
        return view('sv.final-reports', ['reports' => $this->portal->finalReports(request()->user())]);
    }

    /**
     * Authorize FinalReportPolicy review and require an active or completed placement before streaming the
     * private versioned PDF.
     *
     * @param FinalReport $report Final report version under review or selected for download.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function finalReportFile(FinalReport $report): StreamedResponse
    {
        Gate::authorize('review', $report);
        abort_unless(in_array($report->placement?->status, [PlacementStatus::ACTIVE, PlacementStatus::COMPLETED], true), 403);
        abort_unless(Storage::disk('local')->exists($report->file_path), 404);

        return Storage::disk('local')->response($report->file_path, "laporan-v{$report->version}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Authorize review then let the service ensure the latest active submitted report is the one being
     * decided.
     *
     * @param FinalReportDecisionRequest $request Validated final report decision form request.
     * @param FinalReport $report Final report version under review or selected for download.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function decideFinalReport(FinalReportDecisionRequest $request, FinalReport $report): RedirectResponse
    {
        Gate::authorize('review', $report);
        $this->portal->decideFinalReport($request->user(), $report, $request->string('decision')->toString(), $request->validated('revision_note'));

        return back()->with('status', 'Tinjauan laporan akhir berhasil disimpan.');
    }

    /**
     * Authorize project listing and load assigned placements, project records and available planning items
     * for the form.
     *
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function projects(): View
    {
        Gate::authorize('viewAny', Project::class);

        return view('sv.projects', [
            'projects' => $this->portal->projects(request()->user()),
            'placements' => $this->portal->internPlacements(request()->user()),
            'renstraItems' => $this->portal->availableRenstraItems(),
            'statuses' => ProjectStatus::cases(),
            'priorities' => Priority::cases(),
        ]);
    }

    /**
     * Authorize project creation, then create it under the supervisor's subdivision through the portal
     * service.
     *
     * @param ProjectRequest $request Validated project form request.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function storeProject(ProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);
        $this->portal->createProject($request->user(), $request->validated());

        return back()->with('status', 'Project berhasil dibuat.');
    }

    /**
     * Authorize the project update and let the service verify ownership while applying validated changes.
     *
     * @param ProjectRequest $request Validated project form request.
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function updateProject(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->updateProject($request->user(), $project, $request->validated());

        return back()->with('status', 'Project berhasil diperbarui.');
    }

    /**
     * Authorize project deletion and delegate removal of its tasks and memberships.
     *
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function deleteProject(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);
        $this->portal->deleteProject(request()->user(), $project);

        return back()->with('status', 'Project berhasil dihapus.');
    }

    /**
     * Authorize the project update then delegate adding an eligible placement and recording an audit
     * entry.
     *
     * @param ProjectMemberRequest $request Validated project member form request.
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function addMember(ProjectMemberRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->addProjectMember($request->user(), $project, (int) $request->validated('placement_id'));

        return back()->with('status', 'Peserta ditambahkan ke project.');
    }

    /**
     * Authorize the project update and delegate membership removal after checking outstanding task
     * assignments.
     *
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @param int $placement Route-bound placement or submitted placement ID for the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function removeMember(Project $project, int $placement): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->removeProjectMember(request()->user(), $project, $placement);

        return back()->with('status', 'Anggota project dihapus.');
    }

    /**
     * Render tasks for the supervisor's active placements with TaskStatus columns.
     *
     * @return View
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function board(): View
    {
        return view('sv.board', ['tasks' => $this->portal->taskBoard(request()->user()), 'statuses' => TaskStatus::cases()]);
    }

    /**
     * Authorize the task update, delegate status and progress changes and flash the task panel ID.
     *
     * @param MoveTaskRequest $request Validated move task form request.
     * @param Task $task Route-bound task targeted by the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function moveTask(MoveTaskRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $this->portal->moveAssignedTask($request->user(), $task, TaskStatus::from($request->validated('status')), (int) $request->validated('progress'));

        return back()->with('status', 'Tugas berhasil dipindahkan.')->with('open_task', $task->id);
    }

    /**
     * Authorize task update, delegate comment creation on an assigned task and reopen its panel.
     *
     * @param TaskCommentRequest $request Validated task comment form request.
     * @param Task $task Route-bound task targeted by the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function commentAssignedTask(TaskCommentRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $this->portal->commentAssignedTask($request->user(), $task, $request->validated('body'));

        return back()->with('status', 'Komentar berhasil dikirim.')->with('open_task', $task->id);
    }

    /**
     * Authorize the project update and create a task after service-level assignee checks.
     *
     * @param TaskRequest $request Validated task form request.
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function storeTask(TaskRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->createTask($request->user(), $project, $request->validated());

        return back()->with('status', 'Tugas berhasil ditambahkan.');
    }

    /**
     * Authorize the project update and delegate changes to a matching task with an eligible assignee.
     *
     * @param TaskRequest $request Validated task form request.
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @param Task $task Route-bound task targeted by the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function updateTask(TaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->updateTask($request->user(), $project, $task, $request->validated());

        return back()->with('status', 'Tugas berhasil diperbarui.');
    }

    /**
     * Authorize the project update and delete its matching task through the service.
     *
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @param Task $task Route-bound task targeted by the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function deleteTask(Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->deleteTask(request()->user(), $project, $task);

        return back()->with('status', 'Tugas berhasil dihapus.');
    }

    /**
     * Authorize the project update and append a comment to its matching task.
     *
     * @param TaskCommentRequest $request Validated task comment form request.
     * @param Project $project Route-bound project targeted by the supervisor action.
     * @param Task $task Route-bound task targeted by the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function commentTask(TaskCommentRequest $request, Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->commentTask($request->user(), $project, $task, $request->validated('body'));

        return back()->with('status', 'Komentar berhasil dikirim.');
    }

    /**
     * Authorize evaluation listing and render the supervisor's active roster and completed forms.
     *
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function evaluations(): View
    {
        Gate::authorize('viewAny', Evaluation::class);

        return view('sv.evaluations', [
            'placements' => $this->portal->internPlacements(request()->user())->load('evaluation'),
            'completed' => $this->portal->completedEvaluations(request()->user()),
        ]);
    }

    /**
     * Load evaluation form data for the assigned placement and check view permission when an evaluation
     * exists.
     *
     * @param Placement $placement Route-bound placement or submitted placement ID for the operation.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function editEvaluation(Placement $placement): View
    {
        $data = $this->evaluations->formData(request()->user(), $placement->id);
        if ($data['evaluation']) {
            Gate::authorize('view', $data['evaluation']);
        }

        return view('sv.evaluation-form', $data);
    }

    /**
     * Choose the create or update ability based on whether an evaluation exists, then delegate draft
     * scoring.
     *
     * @param EvaluationDraftRequest $request Validated evaluation draft form request.
     * @param Placement $placement Route-bound placement or submitted placement ID for the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function saveEvaluation(EvaluationDraftRequest $request, Placement $placement): RedirectResponse
    {
        $evaluation = Evaluation::query()->where('placement_id', $placement->id)->first();
        if ($evaluation) {
            Gate::authorize('update', $evaluation);
        } else {
            Gate::authorize('create', Evaluation::class);
        }
        $this->evaluations->saveDraft($request->user(), $placement->id, $request->validated('scores'));

        return back()->with('status', 'Draf penilaian berhasil disimpan.');
    }

    /**
     * Look up the placement evaluation, authorize locking and delegate score finalization.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param Placement $placement Route-bound placement or submitted placement ID for the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function lockEvaluation(Request $request, Placement $placement): RedirectResponse
    {
        $evaluation = Evaluation::query()->where('placement_id', $placement->id)->firstOrFail();
        Gate::authorize('lock', $evaluation);
        $this->evaluations->lock($request->user(), $placement->id);

        return back()->with('status', 'Penilaian berhasil dikunci.');
    }
}
