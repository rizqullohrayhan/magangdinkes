<?php

namespace App\Http\Controllers\Intern;

use App\Enums\CertificateStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(): View
    {
        $id = auth()->user()->intern?->id;

        return view('in.certificate', ['certificates' => Certificate::query()->with('placement.subdivision.division')->whereHas('placement', fn ($q) => $q->where('intern_id', $id))->latest()->get()]);
    }

    public function download(Certificate $certificate)
    {
        Gate::authorize('view', $certificate);
        abort_unless($certificate->status === CertificateStatus::ISSUED && $certificate->file_path, 404);

        return Storage::disk('local')->download($certificate->file_path, 'sertifikat.pdf');
    }
}
