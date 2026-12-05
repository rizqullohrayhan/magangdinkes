<?php

namespace App\DataTables;

use App\Enums\CertificateStatus;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CertificateDataTable
{
    public function query(bool $readOnly): Builder
    {
        return Placement::query()
            ->select(['id', 'intern_id', 'subdivision_id', 'start_date', 'end_date'])
            ->with(['intern.user:id,name', 'subdivision.division:id,name', 'certificate', 'certificateDraftRequest'])
            ->when($readOnly, fn (Builder $query) => $query->whereHas('certificate'))
            ->latest('start_date')->latest('id');
    }

    public function filter(Builder $query, ?string $status, string $search): Builder
    {
        $status = CertificateStatus::tryFrom($status ?? '');
        $search = trim($search);

        return $query->when($status, fn (Builder $query) => $query->whereHas('certificate', fn (Builder $certificate) => $certificate->where('status', $status)))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $filter) => $filter
                ->whereHas('intern.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
                ->orWhereHas('certificate', fn (Builder $certificate) => $certificate->where('number', 'like', "%{$search}%"))));
    }

    public function selectable(Builder $query): Builder
    {
        return $query->whereDoesntHave('certificate', fn (Builder $certificate) => $certificate->where('status', '!=', CertificateStatus::REJECTED))
            ->whereDoesntHave('certificateDraftRequest', fn (Builder $request) => $request->whereNull('error'));
    }

    public function response(Request $request, bool $readOnly)
    {
        $filters = $request->validate(['status' => ['nullable', 'string', 'max:20'], 'search.value' => ['nullable', 'string', 'max:100']]);
        $status = $filters['status'] ?? null;
        $search = $filters['search']['value'] ?? '';
        $base = $this->query($readOnly);

        return DataTables::eloquent($base)
            ->filter(fn (Builder $query) => $this->filter($query, $status, $search))
            ->with('selectableTotal', $readOnly ? 0 : $this->selectable($this->filter(clone $base, $status, $search))->count())
            ->addColumn('select_checkbox', fn (Placement $placement) => $readOnly ? '' : view('hr.partials.certificate-checkbox', compact('placement'))->render())
            ->addColumn('participant', fn (Placement $placement) => $placement->certificate?->printed_name ?? $placement->intern?->user?->name)
            ->addColumn('subdivision', fn (Placement $placement) => $placement->subdivision?->division?->name.' / '.$placement->subdivision?->name)
            ->addColumn('period', fn (Placement $placement) => $placement->start_date->translatedFormat('d M Y').' s.d. '.$placement->end_date->translatedFormat('d M Y'))
            ->addColumn('status_badge', fn (Placement $placement) => view('hr.partials.certificate-status', ['placement' => $placement, 'readOnly' => $readOnly])->render())
            ->addColumn('number', fn (Placement $placement) => in_array($placement->certificate?->status, [CertificateStatus::ISSUED, CertificateStatus::REVOKED], true) ? $placement->certificate?->number : null)
            ->addColumn('issue_date', fn (Placement $placement) => $placement->certificate?->issue_date?->format('d/m/Y'))
            ->addColumn('actions', fn (Placement $placement) => $readOnly ? '' : view('hr.partials.certificate-actions', compact('placement'))->render())
            ->only(['id', 'select_checkbox', 'participant', 'subdivision', 'period', 'status_badge', 'number', 'issue_date', 'actions'])
            ->rawColumns(['select_checkbox', 'status_badge', 'actions'])
            ->toJson();
    }
}
