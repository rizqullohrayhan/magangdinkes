<?php

namespace App\DataTables;

use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies SDMK placement rows with organizational, supervisor and application details. */
class PlacementDataTable extends ScopedDataTable
{
    /**
     * Build the placement query with optional status, application tracking code, subdivision and
     * supervisor filters.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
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
            ->when($filters['status'] ?? null, /** Apply the filter for status. */ fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['application_code'] ?? null, /** Apply the application tracking code filter when supplied. */ fn (Builder $q, string $code) => $q
                ->whereHas('application', /** Match the full tracking code on the linked application. */ fn (Builder $application) => $application->where('tracking_code', $code)))
            ->when($filters['subdivision_id'] ?? null, /** Apply the filter for subdivision id. */ fn (Builder $q, $id) => $q->where('subdivision_id', $id))
            ->when($filters['supervisor_id'] ?? null, /** Apply the filter for supervisor id. */ fn (Builder $q, $id) => $q->where('supervisor_id', $id));
    }

    /**
     * Present participant and assignment details, localized dates and actions, and support searches by
     * participant or tracking code.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table
            ->addColumn('intern_name', /** Resolve intern name for the table row. */ fn (Placement $p) => $p->intern?->user?->name)
            ->addColumn('subdivision_name', /** Resolve subdivision name for the table row. */ fn (Placement $p) => $p->subdivision?->name)
            ->addColumn('division_name', /** Resolve division name for the table row. */ fn (Placement $p) => $p->subdivision?->division?->name)
            ->addColumn('supervisor_name', /** Resolve supervisor name for the table row. */ fn (Placement $p) => $p->supervisor?->user?->name)
            ->addColumn('location_name', /** Resolve location name for the table row. */ fn (Placement $p) => $p->attendanceLocation?->name)
            ->addColumn('tracking_code', /** Resolve tracking code for the table row. */ fn (Placement $p) => $p->application?->tracking_code)
            ->addColumn('actions', /** Render row actions for the current screen. */ fn (Placement $p) => view('hr.partials.placement-actions', ['placement' => $p])->render())
            ->editColumn('start_date', /** Format start date for the table. */ fn (Placement $p) => $p->start_date?->translatedFormat('d M Y'))
            ->editColumn('end_date', /** Format end date for the table. */ fn (Placement $p) => $p->end_date?->translatedFormat('d M Y'))
            ->orderColumn('intern_name', 'intern_id $1')
            ->filterColumn('intern_name', /** Apply search to the related intern name column. */ fn ($q, $keyword) => $q->whereHas('intern.user', /** Apply the search keyword through intern.user. */ fn ($u) => $u->where('name', 'like', "%{$keyword}%")))
            ->filterColumn('tracking_code', /** Apply search to the related tracking code column. */ fn ($q, $keyword) => $q->whereHas('application', /** Apply the search keyword through application. */ fn ($a) => $a->where('tracking_code', 'like', "%{$keyword}%")));
    }

    /**
     * Allow the rendered placement actions column to contain HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
