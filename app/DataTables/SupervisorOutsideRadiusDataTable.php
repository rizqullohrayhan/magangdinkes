<?php

namespace App\DataTables;

use App\Enums\ApprovalStatus;
use App\Models\Attendance;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies pending outside-radius attendance for the supervisor review queue. */
class SupervisorOutsideRadiusDataTable extends ScopedDataTable
{
    /**
     * Return pending outside-radius attendance for active placements assigned to the supervisor. Return an
     * empty query without a supervisor profile.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return Attendance::query()->whereRaw('1 = 0');
        }

        return Attendance::query()->select(['id', 'placement_id', 'date', 'check_in_at', 'check_in_distance_m', 'radius_snapshot_m', 'status', 'approval_status', 'note', 'check_in_photo', 'check_out_photo', 'check_in_latitude', 'check_in_longitude', 'check_out_latitude', 'check_out_longitude'])
            ->where('status', 'outside_radius')
            // ->where('approval_status', 'pending')
            ->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            ->with(['placement.intern.user:id,name', 'placement.attendanceLocation:id,name']);
    }

    /**
     * Show the intern, date, arrival time and attendance location with review actions. Search via intern
     * and location relations.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', /** Resolve intern name for the table row. */ fn (Attendance $a) => $a->placement?->intern?->user?->name)
            ->editColumn('date', /** Format date for the table. */ fn (Attendance $a) => $a->date?->translatedFormat('d M Y'))
            ->editColumn('check_in_at', /** Format check in at for the table. */ fn (Attendance $a) => $a->check_in_at?->format('H:i'))
            ->addColumn('location_name', /** Resolve location name for the table row. */ fn (Attendance $a) => $a->placement?->attendanceLocation?->name)
            ->addColumn('actions', 
                /** Render row actions for the current screen. */ 
                fn (Attendance $a) => ($a->approval_status?->value === ApprovalStatus::PENDING->value) ? view('sv.partials.outside-radius-action', compact('a'))->render() : null
            )
            ->orderColumn('intern_name', 'placement_id $1')
            ->filterColumn('intern_name', /** Apply search to the related intern name column. */ fn ($q, $keyword) => $q->whereHas('placement.intern.user', /** Apply the search keyword through placement.intern.user. */ fn ($u) => $u->where('name', 'like', "%{$keyword}%")))
            ->filterColumn('location_name', /** Apply search to the related location name column. */ fn ($q, $keyword) => $q->whereHas('placement.attendanceLocation', /** Apply the search keyword through placement.attendanceLocation. */ fn ($l) => $l->where('name', 'like', "%{$keyword}%")));
    }

    /**
     * Allow the rendered attendance actions to contain HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
