<?php

namespace App\DataTables;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class InternAttendanceDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return Attendance::query()->select(['id', 'placement_id', 'date', 'check_in_at', 'check_out_at', 'status', 'approval_status', 'check_in_distance_m', 'radius_snapshot_m'])
            ->whereHas('placement', fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'))
            ->with('placement:id,intern_id');
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->editColumn('date', fn (Attendance $a) => $a->date?->timezone(config('app.timezone'))->translatedFormat('d M Y'))
            ->editColumn('check_in_at', fn (Attendance $a) => $a->check_in_at?->timezone(config('app.timezone'))->format('H:i') ?? '—')
            ->editColumn('check_out_at', fn (Attendance $a) => $a->check_out_at?->timezone(config('app.timezone'))->format('H:i') ?? '—')
            ->addColumn('distance', fn (Attendance $a) => ($a->check_in_distance_m ?? '—').' m / '.($a->radius_snapshot_m ?? '—').' m')
            ->addColumn('photos', fn (Attendance $a) => view('in.partials.attendance-photos', compact('a'))->render());
    }

    protected function rawColumns(): array
    {
        return ['photos'];
    }
}
