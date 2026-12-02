<?php

namespace App\DataTables;

use App\Models\Certificate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class ExecutiveCertificateDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $filters = $request->validate(['status' => ['nullable', 'in:requested,approved,rejected,issued,revoked']]);

        return Certificate::query()->select(['id', 'placement_id', 'number', 'printed_name', 'status', 'created_at'])
            ->with(['placement.intern.user:id,name', 'placement.subdivision.division:id,name'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status));
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', fn (Certificate $c) => $c->printed_name)
            ->addColumn('division_name', fn (Certificate $c) => $c->placement?->subdivision?->division?->name)
            ->addColumn('subdivision_name', fn (Certificate $c) => $c->placement?->subdivision?->name)
            ->addColumn('period', fn (Certificate $c) => $c->placement?->start_date?->translatedFormat('d M Y').' – '.$c->placement?->end_date?->translatedFormat('d M Y'))
            ->addColumn('actions', fn (Certificate $c) => view('ex.partials.certificate-actions', ['certificate' => $c])->render());
    }

    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
