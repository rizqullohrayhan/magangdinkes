<?php

namespace App\DataTables;

use App\Models\AttendanceCorrection;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class SupervisorCorrectionDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return AttendanceCorrection::query()->whereRaw('1 = 0');
        }

        return AttendanceCorrection::query()->select(['id', 'attendance_id', 'reason', 'proposed_check_in_at', 'proposed_check_out_at', 'status', 'note', 'created_at'])
            ->where('status', 'pending')->whereHas('attendance', fn ($q) => $q->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id')))
            ->with('attendance.placement.intern.user:id,name');
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', fn (AttendanceCorrection $c) => $c->attendance?->placement?->intern?->user?->name)
            ->addColumn('attendance_date', fn (AttendanceCorrection $c) => $c->attendance?->date?->translatedFormat('d M Y'))
            ->addColumn('current_times', fn (AttendanceCorrection $c) => $c->attendance?->check_in_at?->format('H:i').' / '.$c->attendance?->check_out_at?->format('H:i'))
            ->addColumn('proposed_times', fn (AttendanceCorrection $c) => $c->proposed_check_in_at?->format('d M H:i').' / '.$c->proposed_check_out_at?->format('d M H:i'))
            ->addColumn('actions', fn (AttendanceCorrection $c) => view('sv.partials.approval-action', ['route' => route('sv.approvals.correction', $c), 'id' => 'correction-'.$c->id])->render())
            ->orderColumn('intern_name', 'attendance_id $1')
            ->filterColumn('intern_name', fn ($q, $keyword) => $q->whereHas('attendance.placement.intern.user', fn ($u) => $u->where('name', 'like', "%{$keyword}%")));
    }

    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
