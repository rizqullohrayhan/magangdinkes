<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\ApplicationDataTable;
use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkActionRequest;
use App\Http\Requests\Hr\AcceptApplicationRequest;
use App\Http\Requests\Hr\BulkAcceptApplicationRequest;
use App\Http\Requests\Hr\RejectApplicationRequest;
use App\Models\Application;
use App\Models\AttendanceLocation;
use App\Models\Supervisor;
use App\Services\ApplicationWorkflowService;
use App\Services\BulkDecisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Application::class);

        return view('hr.applications', [
            'statuses' => ApplicationStatus::cases(),
            'bulkSupervisors' => Supervisor::query()->with(['user', 'subdivision'])->orderBy('id')->get(),
            'bulkLocations' => AttendanceLocation::query()->with('subdivision')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function data(Request $request, ApplicationDataTable $dataTable)
    {
        return $dataTable->response($request);
    }

    public function bulkReject(BulkActionRequest $request, BulkDecisionService $service): RedirectResponse
    {
        $result = $service->run('applications', $request->user(), $request->validated());
        $message = "{$result['success']} berhasil, {$result['skipped_count']} dilewati.";
        if ($result['truncated']) {
            $message .= ' Pilihan dibatasi maksimal 200 data per aksi.';
        }

        return back()->with('status', $message)
            ->with('bulk_skipped', $result['skipped'])
            ->with('bulk_skipped_count', $result['skipped_count']);
    }

    public function bulkAccept(BulkAcceptApplicationRequest $request, BulkDecisionService $service): RedirectResponse
    {
        $result = $service->acceptApplications($request->user(), $request->validated());
        $message = "{$result['success']} berhasil, {$result['skipped_count']} dilewati.";
        if ($result['truncated']) {
            $message .= ' Pilihan dibatasi maksimal 200 data per aksi.';
        }

        return back()->with('status', $message)
            ->with('bulk_skipped', $result['skipped'])
            ->with('bulk_skipped_count', $result['skipped_count']);
    }

    public function downloadCoverLetter(Application $application): StreamedResponse
    {
        Gate::authorize('view', $application);

        abort_unless(Storage::disk('local')->exists($application->cover_letter_path), 404);

        return Storage::disk('local')->download(
            $application->cover_letter_path,
            "Surat-Pengantar-{$application->tracking_code}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function reject(
        RejectApplicationRequest $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('verify', $application);
        $workflow->reject($application, $request->validated('reason'));

        return back()->with('status', 'Pengajuan berhasil ditolak dan pemohon telah diberi tahu.');
    }

    public function accept(
        AcceptApplicationRequest $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('verify', $application);
        $workflow->accept($application, $request->validated());

        return back()->with('status', 'Pengajuan diterima dan penempatan berhasil dibuat. Email pengaturan kata sandi masuk antrean.');
    }
}
