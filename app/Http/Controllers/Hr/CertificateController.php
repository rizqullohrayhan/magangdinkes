<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\CertificateDataTable;
use App\Enums\CertificateStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\BulkCertificateDraftRequest;
use App\Http\Requests\Hr\IssueCertificateRequest;
use App\Http\Requests\Hr\RevokeCertificateRequest;
use App\Models\Certificate;
use App\Models\Placement;
use App\Services\CertificateDownloadService;
use App\Services\CertificateDraftQueue;
use App\Services\CertificatePdfService;
use App\Services\CertificateWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves certificate lists for SDMK and executives, and SDMK draft, issue, download and revocation
 * actions through CertificatePolicy.
 */
class CertificateController extends Controller
{
    /**
     * Authorize certificate listing and render the request table with role-specific controls.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Certificate::class);

        return view('hr.certificate-requests', [
            'readOnly' => $request->user()->role === UserRole::EXECUTIVE,
            'statuses' => [CertificateStatus::Draft, CertificateStatus::ISSUED, CertificateStatus::REVOKED, CertificateStatus::REJECTED],
        ]);
    }

    /**
     * Return certificate rows in read-only mode for executives or with actions for SDMK.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param CertificateDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function data(Request $request, CertificateDataTable $table)
    {
        Gate::authorize('viewAny', Certificate::class);

        return $table->response($request, $request->user()->role === UserRole::EXECUTIVE);
    }

    /**
     * Authorize draft creation and render the private PDF synchronously through
     * CertificateWorkflowService.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param Placement $placement Route-bound placement or submitted placement ID for the operation.
     * @param CertificateWorkflowService $workflow Draft, issuance and revocation workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function create(Request $request, Placement $placement, CertificateWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('create', Certificate::class);
        $workflow->createDraft($placement, $request->user());

        return back()->with('status', 'Draft sertifikat siap diunduh.');
    }

    /**
     * Render a temporary certificate PDF inline for SDMK layout debugging without storing it.
     *
     * @param Placement $placement Placement used to populate the preview certificate.
     * @param CertificatePdfService $pdf Renderer that produces the preview bytes without persistence.
     * @return Response Inline PDF response with private, no-store caching.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the certificate creation ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the application is not local or testing.
     */
    public function preview(Placement $placement, CertificatePdfService $pdf): Response
    {
        Gate::authorize('create', Certificate::class);
        abort_unless(app()->environment('local', 'testing'), 404);

        return response($pdf->renderPreview($placement), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sertifikat-preview.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Use the submitted placement IDs or resolve up to 200 selectable rows from the filtered table.
     * Deduplicate IDs before asking CertificateDraftQueue to dispatch jobs.
     *
     * @param BulkCertificateDraftRequest $request Validated bulk certificate draft form request.
     * @param CertificateDataTable $table Scoped DataTables adapter that builds the response rows.
     * @param CertificateDraftQueue $queue Dispatcher for eligible certificate draft requests.
     * @return RedirectResponse
     */
    public function bulk(BulkCertificateDraftRequest $request, CertificateDataTable $table, CertificateDraftQueue $queue): RedirectResponse
    {
        $ids = $request->validated('ids', []);
        if ($request->boolean('select_all')) {
            $query = $table->filter($table->query(false), $request->validated('filter.status'), $request->validated('filter.search') ?? '');
            $ids = $table->selectable($query)->limit(200)->pluck('id')->all();
        }
        $count = $queue->dispatch(array_unique($ids), $request->user());

        return back()->with('status', "{$count} draft masuk antrean. Maksimal 200 penempatan per aksi.");
    }

    /**
     * Authorize issue access, require an existing placement and regenerate the draft PDF through the
     * workflow.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param Certificate $certificate Certificate selected for issuance, verification or download.
     * @param CertificateWorkflowService $workflow Draft, issuance and revocation workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function regenerate(Request $request, Certificate $certificate, CertificateWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('issue', $certificate);
        abort_unless($certificate->placement, 404);
        $workflow->createDraft($certificate->placement, $request->user(), regenerate: true);

        return back()->with('status', 'Draft sistem diperbarui. Salinan di komputer Anda tetap tersedia.');
    }

    /**
     * Authorize issuance and render the form only for a draft or issued certificate.
     *
     * @param Certificate $certificate Certificate selected for issuance, verification or download.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function issueForm(Certificate $certificate): View
    {
        Gate::authorize('issue', $certificate);
        abort_unless(in_array($certificate->status, [CertificateStatus::Draft, CertificateStatus::ISSUED], true), 404);

        return view('hr.issue-certificate', compact('certificate'));
    }

    /**
     * Pass the verified number, date, reason and uploaded PDF to the certificate workflow and redirect to
     * requests.
     *
     * @param IssueCertificateRequest $request Validated issue certificate form request.
     * @param Certificate $certificate Certificate selected for issuance, verification or download.
     * @param CertificateWorkflowService $workflow Draft, issuance and revocation workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function issue(IssueCertificateRequest $request, Certificate $certificate, CertificateWorkflowService $workflow): RedirectResponse
    {
        $workflow->issue($certificate, $request->validated(), $request->file('final'), $request->user());

        return redirect()->route('hr.certificate-requests')->with('status', 'Sertifikat terbit dan pemberitahuan peserta masuk antrean.');
    }

    /**
     * Authorize SDMK downloads and stream the private draft while logging access.
     *
     * @param Certificate $certificate Certificate selected for issuance, verification or download.
     * @param CertificateDownloadService $download Audited private certificate stream provider.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function draft(Certificate $certificate, CertificateDownloadService $download): StreamedResponse
    {
        Gate::authorize('downloadForHr', $certificate);

        return $download->download($certificate, draft: true);
    }

    /**
     * Authorize SDMK downloads and stream the issued certificate while logging access.
     *
     * @param Certificate $certificate Certificate selected for issuance, verification or download.
     * @param CertificateDownloadService $download Audited private certificate stream provider.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function download(Certificate $certificate, CertificateDownloadService $download): StreamedResponse
    {
        Gate::authorize('downloadForHr', $certificate);

        return $download->download($certificate);
    }

    /**
     * Pass the validated reason and actor to CertificateWorkflowService and redirect after revocation.
     *
     * @param  RevokeCertificateRequest  $request  Validated revoke certificate form request.
     * @param  Certificate  $certificate  Certificate selected for issuance, verification or download.
     * @param  CertificateWorkflowService  $workflow  Draft, issuance and revocation workflow.
     *
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function revoke(RevokeCertificateRequest $request, Certificate $certificate, CertificateWorkflowService $workflow): RedirectResponse
    {
        $workflow->revoke($certificate, $request->validated('revocation_reason'), $request->user());

        return back()->with('status', 'Sertifikat dicabut.');
    }
}
