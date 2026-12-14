<?php

namespace App\Http\Controllers\Intern;

use App\DataTables\InternActivityLogDataTable;
use App\DataTables\InternAttendanceDataTable;
use App\DataTables\InternCorrectionDataTable;
use App\DataTables\InternLeaveDataTable;
use App\Enums\ActivityLogStatus;
use App\Enums\FinalReportStatus;
use App\Enums\LeaveType;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Services\SelectLookupService;
use App\Http\Requests\LookupRequest;
use App\Http\Requests\Intern\AttendanceRequest;
use App\Http\Requests\Intern\StoreActivityLogRequest;
use App\Http\Requests\Intern\StoreCorrectionRequest;
use App\Http\Requests\Intern\StoreFinalReportRequest;
use App\Http\Requests\Intern\StoreLeaveRequest;
use App\Http\Requests\Intern\UpdateTaskRequest;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Task;
use App\Services\AttendanceCaptureToken;
use App\Services\AttendanceRules;
use App\Services\FinalReportProductService;
use App\Services\InternPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the in.* attendance, leave, activity, task and final report screens through
 * InternPortalService and model policies.
 */
class InternPortalController extends Controller
{
    /**
     * Bind the intern workflow used to resolve the active placement and perform mutations.
     *
     * @param InternPortalService $portal Source of the active intern placement and its workflow operations.
     */
    public function __construct(private readonly InternPortalService $portal) {}

    /**
     * Resolve the authenticated intern's current active placement through the portal service.
     *
     * @return Placement|null
     */
    private function placement(): ?Placement
    {
        return $this->portal->activePlacement(request()->user());
    }

    /**
     * Render the intern portal's empty-placement view.
     *
     * @return View
     */
    private function emptyPlacement(): View
    {
        return view('in.no-placement');
    }

    /**
     * Display the authenticated participant's placement history with read-only summaries.
     *
     * @return View
     */
    public function placementHistory(Request $request): View
    {
        $placements = $request->user()->intern?->placements()
            ->with(['subdivision.division', 'evaluation', 'certificate'])
            ->withCount('attendances')->latest('start_date')->latest('id')->paginate(10);

        return view('in.placement-history', ['placements' => $placements ?? collect()]);
    }

    /**
     * Show read-only placement history including pending work preserved after cancellation.
     *
     * @param Request $request Authenticated participant.
     * @param Placement $placement Owned historical placement.
     *
     * @return View
     */
    public function placementHistoryShow(Request $request, Placement $placement): View
    {
        abort_unless($placement->intern_id === $request->user()->intern?->id, 403);

        return view('in.placement-history-show', [
            'placement' => $placement->load(['subdivision', 'evaluation', 'leaveRequests', 'activityLogs', 'tasks', 'finalReports']),
            'attendances' => $placement->attendances()->with('corrections')->latest('date')->paginate(25),
        ]);
    }

    /**
     * Require the supplied placement ID to match the intern's current active placement.
     *
     * @param int $placementId ID of the placement associated with the requested resource.
     * @return void
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    private function assertCurrentPlacement(int $placementId): void
    {
        abort_unless($this->placement()?->id === $placementId, 403);
    }

    /**
     * Display today's attendance, server time, camera requirement and checkout cutoff. Use the
     * empty-placement view when no placement is active.
     *
     * @param AttendanceRules $rules Clock, photo mode and minimum checkout provider.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function attendance(AttendanceRules $rules): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }
        Gate::authorize('viewAny', Attendance::class);

        $now = $rules->now();
        $minimum = $rules->checkOutTime($now);

        return view('in.attendance', [
            'placement' => $placement, 'today' => $placement->attendances()->forDate($now)->first(),
            'serverTime' => $now, 'checkOutMinimum' => $minimum, 'beforeCheckOut' => $now->format('H:i') < $minimum,
            'requiresPhoto' => $rules->requiresPhoto(),
        ]);
    }

    /**
     * Authorize attendance creation and issue a single-use camera token for the active placement only in
     * photo mode. Mark the JSON response no-store.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param string $type Attendance direction for the route, in or out.
     * @param AttendanceCaptureToken $tokens Issuer of one-use camera tokens.
     * @param AttendanceRules $rules Clock, photo mode and minimum checkout provider.
     * @return JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function captureToken(Request $request, string $type, AttendanceCaptureToken $tokens, AttendanceRules $rules): JsonResponse
    {
        Gate::authorize('create', Attendance::class);
        $placement = $this->placement();
        abort_if($placement === null || ! $rules->requiresPhoto(), 403);

        return response()->json(['token' => $tokens->issue($request->user()->id, $placement, $type, $rules->now())])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Require an active placement and attendance listing permission before returning the attendance table
     * JSON.
     *
     * @param InternAttendanceDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function attendanceData(InternAttendanceDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    /**
     * Authorize attendance creation and delegate check-in for the active placement. Return JSON for camera
     * requests or redirect back, flashing the success message in both cases.
     *
     * @param AttendanceRequest $request Validated attendance form request.
     * @return RedirectResponse|JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function checkIn(AttendanceRequest $request): RedirectResponse|JsonResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', Attendance::class);
        $this->portal->checkIn($placement, $request->user(), $request->validated());

        $message = 'Presensi masuk berhasil dicatat.';
        if ($request->expectsJson()) {
            $request->session()->flash('status', $message);

            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }

    /**
     * Authorize attendance creation and delegate check-out for the active placement. Return JSON for
     * camera requests or redirect back, flashing the success message in both cases.
     *
     * @param AttendanceRequest $request Validated attendance form request.
     * @return RedirectResponse|JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function checkOut(AttendanceRequest $request): RedirectResponse|JsonResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', Attendance::class);
        $this->portal->checkOut($placement, $request->user(), $request->validated());

        $message = 'Presensi pulang berhasil dicatat.';
        if ($request->expectsJson()) {
            $request->session()->flash('status', $message);

            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }

    /**
     * Check current placement ownership and AttendancePolicy before serving the private photo for
     * direction in or out.
     *
     * @param Attendance $attendance Attendance row selected for review, correction or photo access.
     * @param string $type Attendance direction for the route, in or out.
     * @return BinaryFileResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function attendancePhoto(Attendance $attendance, string $type): BinaryFileResponse
    {
        $this->assertCurrentPlacement((int) $attendance->placement_id);
        Gate::authorize('view', $attendance);
        abort_unless(in_array($type, ['in', 'out'], true), 404);
        $path = $type === 'in' ? $attendance->check_in_photo : $attendance->check_out_photo;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        // return Storage::disk('local')->download($path);
        return response()->file(Storage::disk('local')->path($path));
    }

    /**
     * Render the active placement leave form and permitted leave types, or the empty-placement view.
     *
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function leaves(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }
        Gate::authorize('viewAny', LeaveRequest::class);

        return view('in.leaves', ['placement' => $placement, 'types' => LeaveType::cases()]);
    }

    /**
     * Require an active placement and LeaveRequestPolicy viewAny before returning scoped leave rows.
     *
     * @param InternLeaveDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function leavesData(InternLeaveDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', LeaveRequest::class);

        return $table->response(request());
    }

    /**
     * Authorize leave submission, delegate its attachment and pending request to the portal service, and
     * redirect with confirmation.
     *
     * @param StoreLeaveRequest $request Validated store leave form request.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function storeLeave(StoreLeaveRequest $request): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', LeaveRequest::class);
        $this->portal->submitLeave($placement, $request->validated());

        return back()->with('status', 'Pengajuan izin/sakit berhasil dikirim.');
    }

    /**
     * Require current placement ownership and leave visibility before streaming the private attachment.
     *
     * @param LeaveRequest $leave Validated leave form request.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function leaveAttachment(LeaveRequest $leave): StreamedResponse
    {
        $this->assertCurrentPlacement((int) $leave->placement_id);
        Gate::authorize('view', $leave);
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
     * Render the correction page for the active placement, or the empty-placement view.
     *
     * @return View
     */
    public function corrections(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }

        return view('in.corrections', ['placement' => $placement]);
    }

    /**
     * Require an active placement and attendance listing permission before returning correction
     * candidates.
     *
     * @param InternCorrectionDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function correctionsData(InternCorrectionDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    /**
     * Authorize attendance visibility, delegate pending correction creation for the active placement and
     * redirect with confirmation.
     *
     * @param StoreCorrectionRequest $request Validated store correction form request.
     * @param Attendance $attendance Attendance row selected for review, correction or photo access.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function storeCorrection(StoreCorrectionRequest $request, Attendance $attendance): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('view', $attendance);
        $this->portal->submitCorrection($placement, $attendance, $request->validated());

        return back()->with('status', 'Pengajuan koreksi presensi berhasil dikirim.');
    }

    /**
     * Render the activity log page with task choices from the active placement, or the empty-placement
     * view.
     *
     * @return View
     */
    public function activityLogs(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }

        return view('in.activity-logs', ['placement' => $placement, 'tasks' => $placement->tasks()->orderBy('title')->get(['id', 'title'])]);
    }

    /**
     * Search only the tasks attached to the intern's current placement.
     *
     * @return \Illuminate\Http\JsonResponse Paginated task identifiers and titles.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the account cannot view activity logs.
     */
    public function activityTaskLookup(LookupRequest $request, SelectLookupService $lookups): \Illuminate\Http\JsonResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('viewAny', ActivityLog::class);

        return $lookups->results($request, $placement->tasks()->getQuery(), 'tasks.id', 'title');
    }

    /**
     * Require an active placement and ActivityLogPolicy viewAny before returning JSON rows.
     *
     * @param InternActivityLogDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function activityLogsData(InternActivityLogDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', ActivityLog::class);

        return $table->response(request());
    }

    /**
     * Authorize creation and save a draft or submitted log for the active placement.
     *
     * @param StoreActivityLogRequest $request Validated store activity log form request.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function storeActivityLog(StoreActivityLogRequest $request): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', ActivityLog::class);
        $this->portal->saveActivityLog($placement, $request->validated());

        return back()->with('status', 'Log aktivitas berhasil disimpan.');
    }

    /**
     * Authorize editing the bound log and delegate date, ownership and status checks before saving.
     *
     * @param StoreActivityLogRequest $request Validated store activity log form request.
     * @param ActivityLog $log Activity log selected for review or editing.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function updateActivityLog(StoreActivityLogRequest $request, ActivityLog $log): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('update', $log);
        $this->portal->saveActivityLog($placement, $request->validated(), $log);

        return back()->with('status', 'Log aktivitas berhasil diperbarui.');
    }

    /**
     * Authorize removal and require the active placement and draft or rejected status before deleting the
     * log.
     *
     * @param ActivityLog $log Activity log selected for review or editing.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function deleteActivityLog(ActivityLog $log): RedirectResponse
    {
        $this->assertCurrentPlacement((int) $log->placement_id);
        Gate::authorize('delete', $log);
        abort_unless(in_array($log->status, [ActivityLogStatus::DRAFT, ActivityLogStatus::REJECTED], true), 403);
        $log->delete();

        return back()->with('status', 'Log aktivitas berhasil dihapus.');
    }

    /**
     * List assigned tasks with links and comments, or render the empty-placement view.
     *
     * @return View
     */
    public function tasks(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }

        return view('in.tasks', [
            'placement' => $placement,
            'tasks' => $placement->tasks()->with(['project', 'comments.user', 'links'])->orderBy('due_date')->get(),
            'statuses' => collect(TaskStatus::cases()),
        ]);
    }

    /**
     * Authorize the task update and delegate transition and progress rules. Flash validation errors and
     * reopen the task panel on failure, or flash success and reopen it on completion.
     *
     * @param UpdateTaskRequest $request Validated update task form request.
     * @param Task $task Route-bound task targeted by the operation.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function updateTask(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('update', $task);
        try {
            $this->portal->updateTask($placement, $task, $request->validated(), $request->user());
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors())->with('open_task', $task->id);
        }

        return back()->with('status', 'Tugas berhasil diperbarui.')->with('open_task', $task->id);
    }

    /**
     * Show reports and products for the active placement, falling back to the most recently ended
     * completed placement. Use the current page's first report to derive the upload flag and require an
     * active placement for edits.
     *
     * @param FinalReportProductService $products Transactional product writer and editability checker.
     * @return View
     */
    public function finalReport(FinalReportProductService $products): View
    {
        $activePlacement = $this->placement();
        $placement = $activePlacement ?? request()->user()->intern?->placements()->completed()->latest('end_date')->first();
        if ($placement === null) {
            return $this->emptyPlacement();
        }
        $reports = $placement->finalReports()->with('reviewer')->orderByDesc('version')->paginate(15);

        return view('in.final-report', [
            'placement' => $placement, 'reports' => $reports,
            'canUpload' => $activePlacement !== null && ($reports->isEmpty() || $reports->first()->status === FinalReportStatus::REVISION),
            'products' => $placement->finalReportProducts()->get(),
            'canEditProducts' => $activePlacement !== null && $products->canEdit($placement),
        ]);
    }

    /**
     * Authorize creation and delegate private upload and versioning for the current active placement.
     *
     * @param StoreFinalReportRequest $request Validated store final report form request.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function uploadFinalReport(StoreFinalReportRequest $request): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', FinalReport::class);
        $this->portal->uploadFinalReport($placement, $request->validated());

        return back()->with('status', 'Laporan akhir berhasil diunggah.');
    }

    /**
     * Authorize visibility of the selected report and stream its private PDF with a versioned filename.
     *
     * @param FinalReport $report Final report version under review or selected for download.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function downloadFinalReport(FinalReport $report): StreamedResponse
    {
        Gate::authorize('view', $report);
        abort_unless(Storage::disk('local')->exists($report->file_path), 404);

        return Storage::disk('local')->response($report->file_path, "laporan-akhir-v{$report->version}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
