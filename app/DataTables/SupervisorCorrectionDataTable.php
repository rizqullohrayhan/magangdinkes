<?php

namespace App\DataTables;

use App\Enums\ApprovalStatus;
use App\Models\AttendanceCorrection;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies pending attendance corrections for the supervisor review queue. */
class SupervisorCorrectionDataTable extends ScopedDataTable
{
    /**
     * Return pending corrections linked to current active placements assigned to the supervisor. Return an
     * empty query without a supervisor profile.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return AttendanceCorrection::query()->whereRaw('1 = 0');
        }

        return AttendanceCorrection::query()->select(['id', 'attendance_id', 'reason', 'proposed_check_in_at', 'proposed_check_out_at', 'status', 'note', 'created_at'])
            // ->where('status', 'pending')
            ->whereHas('attendance', 
                /** Restrict corrections to attendance on the supervisor’s active placements. */ 
                fn ($q) => $q->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            )
            ->with('attendance.placement.intern.user:id,name');
    }

    /**
     * Show the intern, attendance date, current and proposed times, and render review actions with
     * intern-name searching.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', /** Resolve intern name for the table row. */ fn (AttendanceCorrection $c) => $c->attendance?->placement?->intern?->user?->name)
            ->addColumn('attendance_date', /** Resolve attendance date for the table row. */ fn (AttendanceCorrection $c) => $c->attendance?->date?->translatedFormat('d M Y'))
            ->addColumn('current_times', /** Format the recorded check-in and checkout clock times. */ fn (AttendanceCorrection $c) => $c->attendance?->check_in_at?->format('H:i').' / '.$c->attendance?->check_out_at?->format('H:i'))
            ->addColumn('proposed_times', /** Format the requested replacement timestamps. */ fn (AttendanceCorrection $c) => $c->proposed_check_in_at?->format('d M H:i').' / '.$c->proposed_check_out_at?->format('d M H:i'))
            ->addColumn('actions', 
                /** Render row actions for the current screen. */ 
                fn (AttendanceCorrection $c) => ($c->status?->value === ApprovalStatus::PENDING->value) ? view('sv.partials.approval-action', ['route' => route('sv.approvals.correction', $c), 'id' => 'correction-'.$c->id])->render() : null
            )
            ->orderColumn('intern_name', 'attendance_id $1')
            ->filterColumn('intern_name', /** Apply search to the related intern name column. */ fn ($q, $keyword) => $q->whereHas('attendance.placement.intern.user', /** Apply the search keyword through attendance.placement.intern.user. */ fn ($u) => $u->where('name', 'like', "%{$keyword}%")));
    }

    /**
     * Allow the rendered correction actions to contain HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
