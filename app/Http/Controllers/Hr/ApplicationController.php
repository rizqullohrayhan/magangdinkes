<?php

namespace App\Http\Controllers\Hr;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\AcceptApplicationRequest;
use App\Http\Requests\Hr\RejectApplicationRequest;
use App\Models\Application;
use App\Services\ApplicationWorkflowService;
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
        $filters = $request->validate([
            'status' => ['nullable', 'in:submitted,accepted,rejected'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $applications = Application::query()
            ->with(['institution', 'preferredDivision', 'preferredSubdivision.division', 'histories'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('tracking_code', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        Gate::authorize('viewAny', Application::class);

        return view('hr.applications', [
            'applications' => $applications,
            'statuses' => ApplicationStatus::cases(),
            'filters' => $filters,
        ]);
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
