<?php

namespace App\Http\Controllers\Intern;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Support\Facades\Gate;
use App\Services\CertificateDownloadService;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(): View
    {
        $id = auth()->user()->intern?->id;

        return view('in.certificate', ['certificates' => Certificate::query()->with('placement.subdivision.division')->whereHas('placement', fn ($q) => $q->where('intern_id', $id))->latest()->get()]);
    }

    public function download(Certificate $certificate, CertificateDownloadService $download)
    {
        Gate::authorize('view', $certificate);
        return $download->download($certificate);
    }
}
