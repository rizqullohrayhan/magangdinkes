<?php

namespace App\Http\Controllers\Intern;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Support\Facades\Gate;
use App\Services\CertificateDownloadService;
use Illuminate\View\View;

/** Shows certificates for the authenticated intern and delegates authorized private downloads. */
class CertificateController extends Controller
{
    /**
     * List certificates linked to placements owned by the intern, with subdivision and division details.
     *
     * @return View
     */
    public function index(): View
    {
        $id = auth()->user()->intern?->id;

        return view('in.certificate', ['certificates' => Certificate::query()->with('placement.subdivision.division')->whereHas('placement', /** Require the placement to belong to the authenticated intern. */ fn ($q) => $q->where('intern_id', $id)->where('status', '!=', \App\Enums\PlacementStatus::CANCELLED))->latest()->get()]);
    }

    /**
     * Authorize certificate ownership and stream an issued private PDF through the audited download
     * service.
     *
     * @param Certificate $certificate Certificate selected for issuance, verification or download.
     * @param CertificateDownloadService $download Audited private certificate stream provider.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function download(Certificate $certificate, CertificateDownloadService $download)
    {
        Gate::authorize('view', $certificate);
        return $download->download($certificate);
    }
}
