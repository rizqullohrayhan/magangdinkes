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

class SupervisorPortalController extends Controller
{
    public function __construct(
        private readonly SupervisorPortalService $portal,
        private readonly EvaluationService $evaluations,
    ) {}

    public function interns(): View
    {
        return view('sv.interns', [
            'placements' => $this->portal->internPlacements(request()->user()),
            'minAttendance' => app(SettingService::class)->getInt('min_attendance_percent', 80),
        ]);
    }

    public function outsideRadiusData(SupervisorOutsideRadiusDataTable $table)
    {
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    public function outsideRadius(): View
    {
        return view('sv.outside-radius');
    }

    public function attendancePhoto(Attendance $attendance, string $type): StreamedResponse
    {
        Gate::authorize('approve', $attendance);
        abort_unless($this->portal->activePlacements(request()->user())->whereKey($attendance->placement_id)->exists(), 403);
        abort_unless(in_array($type, ['in', 'out'], true), 404);
        $path = $type === 'in' ? $attendance->check_in_photo : $attendance->check_out_photo;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function decideAttendance(DecisionRequest $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('approve', $attendance);
        $this->portal->decideAttendance($request->user(), $attendance, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Keputusan presensi berhasil disimpan.');
    }

    public function corrections(): View
    {
        return view('sv.corrections');
    }

    public function correctionsData(SupervisorCorrectionDataTable $table)
    {
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    public function decideCorrection(DecisionRequest $request, AttendanceCorrection $correction): RedirectResponse
    {
        Gate::authorize('approve', $correction->attendance);
        $this->portal->decideCorrection($request->user(), $correction, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Keputusan koreksi presensi berhasil disimpan.');
    }

    public function leaves(): View
    {
        return view('sv.leaves');
    }

    public function leavesData(SupervisorLeaveDataTable $table)
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        return $table->response(request());
    }

    public function leaveAttachment(LeaveRequest $leave): StreamedResponse
    {
        Gate::authorize('process', $leave);
        abort_unless($this->portal->activePlacements(request()->user())->whereKey($leave->placement_id)->exists(), 403);
        abort_if(! $leave->attachment_path || ! Storage::disk('local')->exists($leave->attachment_path), 404);

        return Storage::disk('local')->download($leave->attachment_path);
    }

    public function decideLeave(DecisionRequest $request, LeaveRequest $leave): RedirectResponse
    {
        Gate::authorize('process', $leave);
        $this->portal->decideLeave($request->user(), $leave, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Keputusan izin/sakit berhasil disimpan.');
    }

    public function activityLogs(): View
    {
        return view('sv.activity-logs');
    }

    public function activityLogsData(SupervisorActivityLogDataTable $table)
    {
        Gate::authorize('viewAny', ActivityLog::class);

        return $table->response(request());
    }

    public function decideActivityLog(DecisionRequest $request, ActivityLog $log): RedirectResponse
    {
        Gate::authorize('validateLog', $log);
        $this->portal->decideActivityLog($request->user(), $log, $request->string('decision')->toString(), $request->validated('note'));

        return back()->with('status', 'Validasi log aktivitas berhasil disimpan.');
    }

    public function finalReports(): View
    {
        return view('sv.final-reports', ['reports' => $this->portal->finalReports(request()->user())]);
    }

    public function finalReportFile(FinalReport $report): StreamedResponse
    {
        Gate::authorize('review', $report);
        abort_unless(in_array($report->placement?->status, [PlacementStatus::ACTIVE, PlacementStatus::COMPLETED], true), 403);
        abort_unless(Storage::disk('local')->exists($report->file_path), 404);

        return Storage::disk('local')->download($report->file_path, "laporan-v{$report->version}.pdf");
    }

    public function decideFinalReport(FinalReportDecisionRequest $request, FinalReport $report): RedirectResponse
    {
        Gate::authorize('review', $report);
        $this->portal->decideFinalReport($request->user(), $report, $request->string('decision')->toString(), $request->validated('revision_note'));

        return back()->with('status', 'Tinjauan laporan akhir berhasil disimpan.');
    }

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

    public function storeProject(ProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);
        $this->portal->createProject($request->user(), $request->validated());

        return back()->with('status', 'Project berhasil dibuat.');
    }

    public function updateProject(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->updateProject($request->user(), $project, $request->validated());

        return back()->with('status', 'Project berhasil diperbarui.');
    }

    public function deleteProject(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);
        $this->portal->deleteProject(request()->user(), $project);

        return back()->with('status', 'Project berhasil dihapus.');
    }

    public function addMember(ProjectMemberRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->addProjectMember($request->user(), $project, (int) $request->validated('placement_id'));

        return back()->with('status', 'Peserta ditambahkan ke project.');
    }

    public function removeMember(Project $project, int $placement): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->removeProjectMember(request()->user(), $project, $placement);

        return back()->with('status', 'Anggota project dihapus.');
    }

    public function board(): View
    {
        return view('sv.board', ['tasks' => $this->portal->taskBoard(request()->user()), 'statuses' => TaskStatus::cases()]);
    }

    public function moveTask(MoveTaskRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $this->portal->moveAssignedTask($request->user(), $task, TaskStatus::from($request->validated('status')), (int) $request->validated('progress'));

        return back()->with('status', 'Tugas berhasil dipindahkan.')->with('open_task', $task->id);
    }

    public function commentAssignedTask(TaskCommentRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $this->portal->commentAssignedTask($request->user(), $task, $request->validated('body'));

        return back()->with('status', 'Komentar berhasil dikirim.')->with('open_task', $task->id);
    }

    public function storeTask(TaskRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->createTask($request->user(), $project, $request->validated());

        return back()->with('status', 'Tugas berhasil ditambahkan.');
    }

    public function updateTask(TaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->updateTask($request->user(), $project, $task, $request->validated());

        return back()->with('status', 'Tugas berhasil diperbarui.');
    }

    public function deleteTask(Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->deleteTask(request()->user(), $project, $task);

        return back()->with('status', 'Tugas berhasil dihapus.');
    }

    public function commentTask(TaskCommentRequest $request, Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->portal->commentTask($request->user(), $project, $task, $request->validated('body'));

        return back()->with('status', 'Komentar berhasil dikirim.');
    }

    public function evaluations(): View
    {
        Gate::authorize('viewAny', Evaluation::class);

        return view('sv.evaluations', ['placements' => $this->portal->internPlacements(request()->user())]);
    }

    public function editEvaluation(Placement $placement): View
    {
        $data = $this->evaluations->formData(request()->user(), $placement->id);
        if ($data['evaluation']) {
            Gate::authorize('view', $data['evaluation']);
        }

        return view('sv.evaluation-form', $data);
    }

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

    public function lockEvaluation(Request $request, Placement $placement): RedirectResponse
    {
        $evaluation = Evaluation::query()->where('placement_id', $placement->id)->firstOrFail();
        Gate::authorize('lock', $evaluation);
        $this->evaluations->lock($request->user(), $placement->id);

        return back()->with('status', 'Penilaian berhasil dikunci.');
    }
}
