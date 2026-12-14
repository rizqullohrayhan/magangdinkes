<?php

namespace App\DataTables;

use App\Enums\CertificateStatus;
use App\Enums\PlacementStatus;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

/**
 * Renders certificate requests and executive read-only rows, and shares filters with SDMK bulk draft
 * creation.
 */
class CertificateDataTable
{
    /**
     * Load placements with certificate and draft request relations. Read-only mode limits the table to
     * placements with certificates.
     *
     * @param bool $readOnly Whether the table is rendered for executive viewing without mutation controls.
     * @return Builder
     */
    public function query(bool $readOnly): Builder
    {
        return Placement::query()
            ->where('status', '!=', PlacementStatus::CANCELLED)
            ->select(['id', 'intern_id', 'subdivision_id', 'start_date', 'end_date'])
            ->with(['intern.user:id,name', 'subdivision.division:id,name', 'certificate', 'certificateDraftRequest'])
            ->when($readOnly, /** Require a certificate for executive read-only rows. */ fn (Builder $query) => $query->whereHas('certificate'))
            ->latest('start_date')->latest('id');
    }

    /**
     * Recognize CertificateStatus values and search by participant name or certificate number. Ignore
     * unknown status values and empty search text.
     *
     * @param Builder $query Eloquent query to narrow to matching placement rows.
     * @param string|null $status Optional certificate status backing value to filter by.
     * @param string $search Search text for participant name or certificate number.
     * @return Builder
     */
    public function filter(Builder $query, ?string $status, string $search): Builder
    {
        $status = CertificateStatus::tryFrom($status ?? '');
        $search = trim($search);

        return $query->when($status, /** Limit rows to certificates in the selected state. */ fn (Builder $query) => $query->whereHas('certificate', /** Match the stored certificate status. */ fn (Builder $certificate) => $certificate->where('status', $status)))
            ->when($search !== '', /** Add the search predicate for nonempty search. */ fn (Builder $query) => $query->where(/** Group participant and certificate number conditions. */ fn (Builder $filter) => $filter
                ->whereHas('intern.user', /** Match the intern account name. */ fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
                ->orWhereHas('certificate', /** Match the printed certificate number. */ fn (Builder $certificate) => $certificate->where('number', 'like', "%{$search}%"))));
    }

    /**
     * Restrict draft candidates to rows without non-rejected certificates or pending draft requests.
     *
     * @param Builder $query Eloquent query to narrow to matching placement rows.
     * @return Builder
     */
    public function selectable(Builder $query): Builder
    {
        return $query->whereDoesntHave('certificate', /** Exclude placements carrying a non-rejected certificate. */ fn (Builder $certificate) => $certificate->where('status', '!=', CertificateStatus::REJECTED))
            ->whereDoesntHave('certificateDraftRequest', /** Exclude an existing draft request without an error. */ fn (Builder $request) => $request->whereNull('error'));
    }

    /**
     * Validate filters and return DataTables JSON. Report zero selectable rows and hide actions in
     * read-only mode, and show numbers only for issued or revoked certificates.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param bool $readOnly Whether the table is rendered for executive viewing without mutation controls.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function response(Request $request, bool $readOnly)
    {
        $filters = $request->validate(['status' => ['nullable', 'string', 'max:20'], 'search.value' => ['nullable', 'string', 'max:100']]);
        $status = $filters['status'] ?? null;
        $search = $filters['search']['value'] ?? '';
        $base = $this->query($readOnly);

        return DataTables::eloquent($base)
            ->filter(/** Apply the shared status and search filters to the table. */ fn (Builder $query) => $this->filter($query, $status, $search))
            ->with('selectableTotal', $readOnly ? 0 : $this->selectable($this->filter(clone $base, $status, $search))->count())
            ->addColumn('select_checkbox', /** Render the bulk selection control for eligible rows. */ fn (Placement $placement) => $readOnly ? '' : view('hr.partials.certificate-checkbox', compact('placement'))->render())
            ->addColumn('participant', /** Prefer the certificate printed name, falling back to the intern name. */ fn (Placement $placement) => $placement->certificate?->printed_name ?? $placement->intern?->user?->name)
            ->addColumn('subdivision', /** Resolve subdivision for the table row. */ fn (Placement $placement) => $placement->subdivision?->division?->name.' / '.$placement->subdivision?->name)
            ->addColumn('period', /** Format the inclusive start and end dates for display. */ fn (Placement $placement) => $placement->start_date->translatedFormat('d M Y').' s.d. '.$placement->end_date->translatedFormat('d M Y'))
            ->addColumn('status_badge', /** Render the status badge for the row. */ fn (Placement $placement) => view('hr.partials.certificate-status', ['placement' => $placement, 'readOnly' => $readOnly])->render())
            ->addColumn('number', /** Show the number only for issued or revoked certificates. */ fn (Placement $placement) => in_array($placement->certificate?->status, [CertificateStatus::ISSUED, CertificateStatus::REVOKED], true) ? $placement->certificate?->number : null)
            ->addColumn('issue_date', /** Format the certificate issue date when present. */ fn (Placement $placement) => $placement->certificate?->issue_date?->format('d/m/Y'))
            ->addColumn('actions', /** Render row actions for the current screen. */ fn (Placement $placement) => $readOnly ? '' : view('hr.partials.certificate-actions', compact('placement'))->render())
            ->only(['id', 'select_checkbox', 'participant', 'subdivision', 'period', 'status_badge', 'number', 'issue_date', 'actions'])
            ->rawColumns(['select_checkbox', 'status_badge', 'actions'])
            ->toJson();
    }
}
