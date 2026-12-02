<?php

namespace App\DataTables;

use App\Models\ActivityLog;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class SupervisorActivityLogDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return ActivityLog::query()->whereRaw('1 = 0');
        }

        return ActivityLog::query()->select(['id', 'placement_id', 'date', 'start_time', 'end_time', 'description', 'task_id', 'status', 'supervisor_note', 'created_at'])
            ->where('status', 'submitted')->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            ->with(['placement.intern.user:id,name', 'task:id,title']);
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', fn (ActivityLog $log) => $log->placement?->intern?->user?->name)
            ->editColumn('date', fn (ActivityLog $log) => $log->date?->translatedFormat('d M Y'))
            ->addColumn('time', fn (ActivityLog $log) => substr((string) $log->start_time, 0, 5).'–'.substr((string) $log->end_time, 0, 5))
            ->addColumn('task_title', fn (ActivityLog $log) => $log->task?->title ?? '—')
            ->addColumn('actions', fn (ActivityLog $log) => view('sv.partials.activity-log-action', compact('log'))->render())
            ->orderColumn('intern_name', 'placement_id $1')
            ->filterColumn('intern_name', fn ($q, $keyword) => $q->whereHas('placement.intern.user', fn ($u) => $u->where('name', 'like', "%{$keyword}%")));
    }

    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
