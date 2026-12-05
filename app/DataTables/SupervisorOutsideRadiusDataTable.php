<?php

namespace App\DataTables;

use App\Models\Attendance;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class SupervisorOutsideRadiusDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return Attendance::query()->whereRaw('1 = 0');
        }

        return Attendance::query()->select(['id', 'placement_id', 'date', 'check_in_at', 'check_in_distance_m', 'radius_snapshot_m', 'status', 'approval_status', 'note', 'check_in_photo', 'check_out_photo', 'check_in_latitude', 'check_in_longitude', 'check_out_latitude', 'check_out_longitude'])
            ->where('status', 'outside_radius')->where('approval_status', 'pending')
            ->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            ->with(['placement.intern.user:id,name', 'placement.attendanceLocation:id,name']);
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', fn (Attendance $a) => $a->placement?->intern?->user?->name)
            ->editColumn('date', fn (Attendance $a) => $a->date?->translatedFormat('d M Y'))
            ->editColumn('check_in_at', fn (Attendance $a) => $a->check_in_at?->format('H:i'))
            ->addColumn('location_name', fn (Attendance $a) => $a->placement?->attendanceLocation?->name)
            ->addColumn('actions', fn (Attendance $a) => view('sv.partials.outside-radius-action', compact('a'))->render())
            ->orderColumn('intern_name', 'placement_id $1')
            ->filterColumn('intern_name', fn ($q, $keyword) => $q->whereHas('placement.intern.user', fn ($u) => $u->where('name', 'like', "%{$keyword}%")))
            ->filterColumn('location_name', fn ($q, $keyword) => $q->whereHas('placement.attendanceLocation', fn ($l) => $l->where('name', 'like', "%{$keyword}%")));
    }

    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
