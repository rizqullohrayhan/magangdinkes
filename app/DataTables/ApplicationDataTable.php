<?php

namespace App\DataTables;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\Facades\DataTables;

/**
 * Renders SDMK application rows, selection totals and actions using ApplicationPolicy and the
 * application search scope.
 */
class ApplicationDataTable
{
    /**
     * Authorize application listing, validate filters and build a query with preferred subdivision and
     * division data.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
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
            ->when(
                $validated['status'] ?? null,
                /** Apply the validated application status filter. */
                fn(Builder $query, string $status) => $query->where('status', $status)
            )
            ->select(['id', 'full_name', 'email', 'student_number', 'institution_name', 'preferred_division_id', 'preferred_subdivision_id', 'requested_start_date', 'requested_end_date', 'tracking_code', 'status', 'rejection_reason', 'verified_at', 'cover_letter_path'])
            ->withCount('members')
            ->latest('applications.created_at');
    }

    /**
     * Render filtered application rows with a submitted-only checkbox and selection count, localized
     * dates, private cover letter links and action controls.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function response(Request $request)
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search.value', ''));
        $selectableTotal = ($status && $status !== ApplicationStatus::SUBMITTED->value)
            ? 0
            : Application::query()
            ->where('status', ApplicationStatus::SUBMITTED)
            ->when(
                $search !== '',
                /** Apply search to submitted rows when counting selectable records. */
                fn(Builder $query) => $query->search($search)
            )
            ->count();

        return DataTables::eloquent($this->query($request))
            ->filter(
                /** Apply the member-aware search for displayed rows. */
                fn(Builder $query) => $query->when(
                    $search !== '',
                    /** Match institution, tracking code or application member identity. */
                    fn(Builder $query) => $query->search($search)
                )
            )
            ->addColumn(
                'select_checkbox',
                /** Render the bulk selection control for eligible rows. */
                fn(Application $application): string => $application->status === ApplicationStatus::SUBMITTED
                    ? '<input type="checkbox" class="form-check-input" data-row-select value="' . e((string) $application->id) . '" aria-label="Pilih ' . e($application->full_name) . '">'
                    : '<input type="checkbox" class="form-check-input" disabled aria-label="Pengajuan ' . e($application->full_name) . ' tidak dapat diproses">'
            )
            ->addColumn(
                'subdivision',
                /** Resolve subdivision for the table row. */
                fn(Application $application): string => trim(($application->preferredSubdivision?->division?->name ?? '') . ' - ' . ($application->preferredSubdivision?->name ?? ''))
            )
            ->editColumn(
                'requested_start_date',
                /** Format requested start date for the table. */
                fn(Application $application): string => $application->requested_start_date?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '-'
            )
            ->editColumn(
                'requested_end_date',
                /** Format requested end date for the table. */
                fn(Application $application): string => $application->requested_end_date?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '-'
            )
            ->addColumn(
                'status_badge',
                /** Render the status badge for the row. */
                fn(Application $application): string => view('components.badge', ['status' => $application->status])->render()
            )
            ->addColumn(
                'cover_letter',
                /** Link to the authorized private cover letter download. */
                fn(Application $application): string => '<a class="btn btn-outline-primary btn-sm" href="' . e(route('hr.applications.cover-letter', $application)) . '" target="_blank" rel="noopener">Lihat PDF</a>'
            )
            ->addColumn(
                'actions',
                /** Render row actions for the current screen. */
                fn(Application $application): string => view('hr.partials.application-actions', compact('application'))->render()
            )
            ->addColumn(
                'rejection_reason_display',
                /** Show the application rejection reason or an empty-value marker. */
                fn(Application $application): string => $application->rejection_reason ?? '-'
            )
            ->with('selectableTotal', $selectableTotal)
            ->rawColumns(['select_checkbox', 'status_badge', 'cover_letter', 'actions'])
            ->toJson();
    }
}
