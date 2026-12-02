<?php

namespace App\Http\Controllers\Executive;

use App\DataTables\ExecutiveCertificateDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Executive\CertificateDecisionRequest;
use App\Models\Certificate;
use App\Services\CertificateWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Certificate::class);

        return view('ex.certificates');
    }

    public function data(Request $request, ExecutiveCertificateDataTable $table)
    {
        Gate::authorize('viewAny', Certificate::class);

        return $table->response($request);
    }

    public function decide(CertificateDecisionRequest $request, Certificate $certificate, CertificateWorkflowService $workflow)
    {
        Gate::authorize('approve', $certificate);
        $data = $request->validated();
        $workflow->decide($certificate, $request->user(), $data['decision'] === 'approve', $data['rejection_reason'] ?? null);

        return back()->with('status', $data['decision'] === 'approve' ? 'Sertifikat diterbitkan.' : 'Pengajuan sertifikat ditolak.');
    }
}
