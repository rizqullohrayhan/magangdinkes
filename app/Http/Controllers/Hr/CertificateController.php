<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Placement;
use App\Services\CertificateWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(): View
    {
        $eligible = Placement::query()->with(['intern.user', 'subdivision.division', 'evaluation', 'finalReports', 'certificate'])->latest('start_date')->paginate(25);

        return view('hr.certificate-requests', ['placements' => $eligible]);
    }

    public function request(Placement $placement, CertificateWorkflowService $workflow)
    {
        Gate::authorize('request', Certificate::class);
        $workflow->request($placement, request()->user());

        return back()->with('status', 'Pengajuan sertifikat dikirim ke antrean pimpinan.');
    }

    public function revoke(Request $request, Certificate $certificate, CertificateWorkflowService $workflow)
    {
        Gate::authorize('revoke', $certificate);
        $data = $request->validate(['revocation_reason' => ['required', 'string', 'max:2000']]);
        $workflow->revoke($certificate, $data['revocation_reason']);

        return back()->with('status', 'Sertifikat dicabut.');
    }
}
