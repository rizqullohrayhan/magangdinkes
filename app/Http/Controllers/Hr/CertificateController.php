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
use App\Services\CertificateWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Certificate::class);

        return view('hr.certificate-requests', [
            'readOnly' => $request->user()->role === UserRole::EXECUTIVE,
            'statuses' => [CertificateStatus::Draft, CertificateStatus::ISSUED, CertificateStatus::REVOKED, CertificateStatus::REJECTED],
        ]);
    }

    public function data(Request $request, CertificateDataTable $table)
    {
        Gate::authorize('viewAny', Certificate::class);

        return $table->response($request, $request->user()->role === UserRole::EXECUTIVE);
    }

    public function create(Request $request, Placement $placement, CertificateWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('create', Certificate::class);
        $workflow->createDraft($placement, $request->user());

        return back()->with('status', 'Draft sertifikat siap diunduh.');
    }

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

    public function regenerate(Request $request, Certificate $certificate, CertificateWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('issue', $certificate);
        abort_unless($certificate->placement, 404);
        $workflow->createDraft($certificate->placement, $request->user(), regenerate: true);

        return back()->with('status', 'Draft sistem diperbarui. Salinan di komputer Anda tetap tersedia.');
    }

    public function issueForm(Certificate $certificate): View
    {
        Gate::authorize('issue', $certificate);
        abort_unless(in_array($certificate->status, [CertificateStatus::Draft, CertificateStatus::ISSUED], true), 404);

        return view('hr.issue-certificate', compact('certificate'));
    }

    public function issue(IssueCertificateRequest $request, Certificate $certificate, CertificateWorkflowService $workflow): RedirectResponse
    {
        $workflow->issue($certificate, $request->validated(), $request->file('final'), $request->user());

        return redirect()->route('hr.certificate-requests')->with('status', 'Sertifikat terbit dan pemberitahuan peserta masuk antrean.');
    }

    public function draft(Certificate $certificate, CertificateDownloadService $download): StreamedResponse
    {
        Gate::authorize('downloadForHr', $certificate);

        return $download->download($certificate, draft: true);
    }

    public function download(Certificate $certificate, CertificateDownloadService $download): StreamedResponse
    {
        Gate::authorize('downloadForHr', $certificate);

        return $download->download($certificate);
    }

    public function revoke(RevokeCertificateRequest $request, Certificate $certificate, CertificateWorkflowService $workflow): RedirectResponse
    {
        $workflow->revoke($certificate, $request->validated('revocation_reason'), $request->user());

        return back()->with('status', 'Sertifikat dicabut.');
    }
}
