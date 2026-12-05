<?php

namespace App\DataTables;

use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class PlacementDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,completed,cancelled'],
            'application_code' => ['nullable', 'string', 'max:60'],
            'subdivision_id' => ['nullable', 'integer'],
            'supervisor_id' => ['nullable', 'integer'],
        ]);

        return Placement::query()->select(['id', 'application_id', 'intern_id', 'subdivision_id', 'supervisor_id', 'attendance_location_id', 'start_date', 'end_date', 'status', 'created_at'])
            ->with(['intern.user:id,name,email', 'subdivision.division:id,name', 'supervisor.user:id,name', 'attendanceLocation:id,name', 'application:id,tracking_code'])
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['application_code'] ?? null, fn (Builder $q, string $code) => $q
                ->whereHas('application', fn (Builder $application) => $application->where('tracking_code', $code)))
            ->when($filters['subdivision_id'] ?? null, fn (Builder $q, $id) => $q->where('subdivision_id', $id))
            ->when($filters['supervisor_id'] ?? null, fn (Builder $q, $id) => $q->where('supervisor_id', $id));
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table
            ->addColumn('intern_name', fn (Placement $p) => $p->intern?->user?->name)
            ->addColumn('subdivision_name', fn (Placement $p) => $p->subdivision?->name)
            ->addColumn('division_name', fn (Placement $p) => $p->subdivision?->division?->name)
            ->addColumn('supervisor_name', fn (Placement $p) => $p->supervisor?->user?->name)
            ->addColumn('location_name', fn (Placement $p) => $p->attendanceLocation?->name)
            ->addColumn('tracking_code', fn (Placement $p) => $p->application?->tracking_code)
            ->addColumn('actions', fn (Placement $p) => view('hr.partials.placement-actions', ['placement' => $p])->render())
            ->editColumn('start_date', fn (Placement $p) => $p->start_date?->translatedFormat('d M Y'))
            ->editColumn('end_date', fn (Placement $p) => $p->end_date?->translatedFormat('d M Y'))
            ->orderColumn('intern_name', 'intern_id $1')
            ->filterColumn('intern_name', fn ($q, $keyword) => $q->whereHas('intern.user', fn ($u) => $u->where('name', 'like', "%{$keyword}%")))
            ->filterColumn('tracking_code', fn ($q, $keyword) => $q->whereHas('application', fn ($a) => $a->where('tracking_code', 'like', "%{$keyword}%")));
    }

    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
