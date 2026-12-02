<?php

namespace App\DataTables;

use App\Models\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\Facades\DataTables;

class ApplicationDataTable
{
    public function query(Request $request): Builder
    {
        Gate::authorize('viewAny', Application::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:submitted,accepted,rejected'],
            'search' => ['nullable', 'array'],
            'search.value' => ['nullable', 'string', 'max:100'],
        ]);

        return Application::query()
            ->with(['preferredSubdivision.division'])
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->select(['id', 'full_name', 'email', 'student_number', 'institution_name', 'preferred_division_id', 'preferred_subdivision_id', 'requested_start_date', 'requested_end_date', 'tracking_code', 'status', 'rejection_reason', 'verified_at', 'cover_letter_path'])
            ->latest('applications.created_at');
    }

    public function response(Request $request)
    {
        return DataTables::eloquent($this->query($request))
            ->addColumn('subdivision', fn (Application $application): string => trim(($application->preferredSubdivision?->division?->name ?? '').' · '.($application->preferredSubdivision?->name ?? '')))
            ->editColumn('requested_start_date', fn (Application $application): string => $application->requested_start_date?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '—')
            ->editColumn('requested_end_date', fn (Application $application): string => $application->requested_end_date?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '—')
            ->addColumn('status_badge', fn (Application $application): string => view('components.badge', ['status' => $application->status])->render())
            ->addColumn('cover_letter', fn (Application $application): string => '<a class="btn btn-outline-primary btn-sm" href="'.e(route('hr.applications.cover-letter', $application)).'">Unduh PDF</a>')
            ->addColumn('actions', fn (Application $application): string => view('hr.partials.application-actions', compact('application'))->render())
            ->addColumn('rejection_reason_display', fn (Application $application): string => $application->rejection_reason ?? '—')
            ->rawColumns(['status_badge', 'cover_letter', 'actions'])
            ->toJson();
    }
}
