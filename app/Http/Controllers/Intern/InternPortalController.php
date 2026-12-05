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
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternPortalController extends Controller
{
    public function __construct(private readonly InternPortalService $portal) {}

    private function placement(): ?Placement
    {
        return $this->portal->activePlacement(request()->user());
    }

    private function emptyPlacement(): View
    {
        return view('in.no-placement');
    }

    private function assertCurrentPlacement(int $placementId): void
    {
        abort_unless($this->placement()?->id === $placementId, 403);
    }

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

    public function captureToken(Request $request, string $type, AttendanceCaptureToken $tokens, AttendanceRules $rules): JsonResponse
    {
        Gate::authorize('create', Attendance::class);
        $placement = $this->placement();
        abort_if($placement === null || ! $rules->requiresPhoto(), 403);

        return response()->json(['token' => $tokens->issue($request->user()->id, $placement, $type, $rules->now())])
            ->header('Cache-Control', 'no-store');
    }

    public function attendanceData(InternAttendanceDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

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

    public function attendancePhoto(Attendance $attendance, string $type): StreamedResponse
    {
        $this->assertCurrentPlacement((int) $attendance->placement_id);
        Gate::authorize('view', $attendance);
        abort_unless(in_array($type, ['in', 'out'], true), 404);
        $path = $type === 'in' ? $attendance->check_in_photo : $attendance->check_out_photo;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function leaves(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }
        Gate::authorize('viewAny', LeaveRequest::class);

        return view('in.leaves', ['placement' => $placement, 'types' => LeaveType::cases()]);
    }

    public function leavesData(InternLeaveDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', LeaveRequest::class);

        return $table->response(request());
    }

    public function storeLeave(StoreLeaveRequest $request): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', LeaveRequest::class);
        $this->portal->submitLeave($placement, $request->validated());

        return back()->with('status', 'Pengajuan izin/sakit berhasil dikirim.');
    }

    public function leaveAttachment(LeaveRequest $leave): StreamedResponse
    {
        $this->assertCurrentPlacement((int) $leave->placement_id);
        Gate::authorize('view', $leave);
        abort_if(! $leave->attachment_path || ! Storage::disk('local')->exists($leave->attachment_path), 404);

        return Storage::disk('local')->download($leave->attachment_path);
    }

    public function corrections(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }

        return view('in.corrections', ['placement' => $placement]);
    }

    public function correctionsData(InternCorrectionDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', Attendance::class);

        return $table->response(request());
    }

    public function storeCorrection(StoreCorrectionRequest $request, Attendance $attendance): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('view', $attendance);
        $this->portal->submitCorrection($placement, $attendance, $request->validated());

        return back()->with('status', 'Pengajuan koreksi presensi berhasil dikirim.');
    }

    public function activityLogs(): View
    {
        $placement = $this->placement();
        if ($placement === null) {
            return $this->emptyPlacement();
        }

        return view('in.activity-logs', ['placement' => $placement, 'tasks' => $placement->tasks()->orderBy('title')->get(['id', 'title'])]);
    }

    public function activityLogsData(InternActivityLogDataTable $table)
    {
        abort_if($this->placement() === null, 403);
        Gate::authorize('viewAny', ActivityLog::class);
        // dd($table->response(request()));

        return $table->response(request());
    }

    public function storeActivityLog(StoreActivityLogRequest $request): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', ActivityLog::class);
        $this->portal->saveActivityLog($placement, $request->validated());

        return back()->with('status', 'Log aktivitas berhasil disimpan.');
    }

    public function updateActivityLog(StoreActivityLogRequest $request, ActivityLog $log): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('update', $log);
        $this->portal->saveActivityLog($placement, $request->validated(), $log);

        return back()->with('status', 'Log aktivitas berhasil diperbarui.');
    }

    public function deleteActivityLog(ActivityLog $log): RedirectResponse
    {
        $this->assertCurrentPlacement((int) $log->placement_id);
        Gate::authorize('delete', $log);
        abort_unless(in_array($log->status, [ActivityLogStatus::DRAFT, ActivityLogStatus::REJECTED], true), 403);
        $log->delete();

        return back()->with('status', 'Log aktivitas berhasil dihapus.');
    }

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

    public function uploadFinalReport(StoreFinalReportRequest $request): RedirectResponse
    {
        $placement = $this->placement();
        abort_if($placement === null, 403);
        Gate::authorize('create', FinalReport::class);
        $this->portal->uploadFinalReport($placement, $request->validated());

        return back()->with('status', 'Laporan akhir berhasil diunggah.');
    }

    public function downloadFinalReport(FinalReport $report): StreamedResponse
    {
        Gate::authorize('view', $report);
        abort_unless(Storage::disk('local')->exists($report->file_path), 404);

        return Storage::disk('local')->download($report->file_path, "laporan-akhir-v{$report->version}.pdf");
    }
}
