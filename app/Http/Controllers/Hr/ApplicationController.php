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

/**
 * Handles SDMK application listing, group review, decisions and cover letter access using
 * ApplicationPolicy and workflow services.
 */
class ApplicationController extends Controller
{
    /**
     * Authorize application listing and load status choices, supervisors and active attendance locations for the SDMK bulk form.
     *
     * @param Request $request Route request supplied to the listing action; the view receives server-side filter choices.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Application::class);

        return view('hr.applications', [
            'statuses' => ApplicationStatus::cases(),
            'bulkSupervisors' => Supervisor::query()->with(['user', 'subdivision'])->orderBy('id')->get(),
            'bulkLocations' => AttendanceLocation::query()->with('subdivision')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Require SDMK group access and render either the summary fragment or full details with member and
     * placement relations.
     *
     * @param \App\Services\ApplicantIdentityService $identities Current and historical account suggestions.
     * @param Request $request Request whose ringkas flag selects the summary fragment.
     * @param Application $application Route-bound application being reviewed or updated.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function show(Request $request, Application $application, \App\Services\ApplicantIdentityService $identities): View
    {
        Gate::authorize('viewGroup', $application);

        $application->loadMissing('members');
        $accounts = $request->user()->can('verify', $application)
            ? $identities->suggestions($application, $application->members)
            : collect();

        return view($request->boolean('ringkas') ? 'hr.partials.application-summary' : 'hr.application-detail', [
            'existingAccounts' => $accounts,
            'application' => $application->load([
                'preferredSubdivision', 'members.placement.subdivision', 'members.placement.supervisor.user',
                'members.placement.attendanceLocation',
            ]),
        ]);
    }

    /**
     * Return the application table JSON after its query applies ApplicationPolicy and filters.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param ApplicationDataTable $dataTable Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function data(Request $request, ApplicationDataTable $dataTable)
    {
        return $dataTable->response($request);
    }

    /**
     * Delegate the validated batch rejection to BulkDecisionService and flash the count and skipped
     * results.
     *
     * @param BulkActionRequest $request Validated bulk action form request.
     * @param BulkDecisionService $service Dispatcher for individual decisions and summary reporting.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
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

    /**
     * Delegate the validated bulk placement decisions and flash results, including any records skipped by
     * validation.
     *
     * @param BulkAcceptApplicationRequest $request Validated bulk accept application form request.
     * @param BulkDecisionService $service Dispatcher for individual decisions and summary reporting.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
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

    /**
     * Authorize ApplicationPolicy view and stream the private cover letter with its tracking filename.
     *
     * @param Application $application Route-bound application being reviewed or updated.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function downloadCoverLetter(Application $application): StreamedResponse
    {
        Gate::authorize('view', $application);

        abort_unless(Storage::disk('local')->exists($application->cover_letter_path), 404);

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '-', $application->tracking_code);

        return Storage::disk('local')->response(
            $application->cover_letter_path,
            "Surat-Pengantar-{$safeCode}.pdf",
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    /**
     * Authorize application verification, then delegate transactional rejection and notification and
     * redirect back.
     *
     * @param RejectApplicationRequest $request Validated reject application form request.
     * @param Application $application Route-bound application being reviewed or updated.
     * @param ApplicationWorkflowService $workflow Transactional application and placement workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function reject(
        RejectApplicationRequest $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('verify', $application);
        $workflow->reject($application, $request->validated('reason'));

        return back()->with('status', 'Pengajuan berhasil ditolak dan pemohon telah diberi tahu.');
    }

    /**
     * Authorize application verification, delegate per-member placement decisions and redirect with the
     * verification result.
     *
     * @param AcceptApplicationRequest $request Validated accept application form request.
     * @param Application $application Route-bound application being reviewed or updated.
     * @param ApplicationWorkflowService $workflow Transactional application and placement workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function accept(
        AcceptApplicationRequest $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('verify', $application);
        $workflow->accept($application, $request->validated());

        return back()->with('status', 'Keputusan anggota disimpan. Email hasil verifikasi masuk antrean.');
    }
}
